import { useEffect, useRef, useState } from 'react';
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { getWebGLCapability, scheduleAfterDraw } from '../../../shared/three/webglCapabilities.js';
import { formatMAD } from '../../../shared/utils/formatters.js';
import { PipelineFunnelFallback } from './PipelineFunnelFallback.jsx';

export default function PipelineFunnel3D({ stageSummary = [], isDark = false, onSelectStage }) {
  const mountRef = useRef(null);
  const stagesRef = useRef(stageSummary);
  stagesRef.current = stageSummary;

  const [hoveredStage, setHoveredStage] = useState(null);
  const [contextLost, setContextLost] = useState(false);

  useEffect(() => {
    const container = mountRef.current;
    if (!container) return undefined;

    const { available, isSoftwareGl } = getWebGLCapability();
    if (!available) return undefined;

    const width = container.clientWidth || 480;
    const height = container.clientHeight || 320;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(isDark ? 0x0e1629 : 0xf8fafc);

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 45);
    camera.position.set(0, 1.45, 9.8);
    camera.lookAt(0, -0.25, 0);

    const renderer = new THREE.WebGLRenderer({
      antialias: !isSoftwareGl,
      powerPreference: 'high-performance',
    });
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = isDark ? 1.2 : 1.08;
    renderer.setPixelRatio(isSoftwareGl ? 1 : Math.min(window.devicePixelRatio, 2));
    renderer.setSize(width, height);
    container.appendChild(renderer.domElement);

    const pmrem = new THREE.PMREMGenerator(renderer);
    const envTarget = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = envTarget.texture;
    pmrem.dispose();

    const hemi = new THREE.HemisphereLight(0xf1f5f9, isDark ? 0x0b1224 : 0x94a3b8, 0.95);
    scene.add(hemi);
    const keyLight = new THREE.DirectionalLight(0xffffff, 1.6);
    keyLight.position.set(4, 7, 5);
    scene.add(keyLight);

    const funnelGroup = new THREE.Group();
    funnelGroup.position.set(0, 0.35, 0);
    scene.add(funnelGroup);

    const disposables = [];
    const tierMeshes = [];
    const tierRadii = [2.25, 1.88, 1.54, 1.24, 0.96, 0.72];
    const tierY = [1.65, 0.99, 0.33, -0.33, -0.99, -1.65];

    stagesRef.current.forEach((stage, idx) => {
      const topR = tierRadii[idx] || 0.72;
      const botR = idx < 5 ? (tierRadii[idx + 1] || 0.6) * 0.98 : 0.56;
      const y = tierY[idx] ?? 0;

      const geo = new THREE.CylinderGeometry(topR, botR, 0.5, 36, 1, false);
      const mat = new THREE.MeshPhysicalMaterial({
        color: new THREE.Color(stage.color),
        roughness: 0.28,
        metalness: 0.35,
        clearcoat: 0.85,
        clearcoatRoughness: 0.15,
      });
      const mesh = new THREE.Mesh(geo, mat);
      mesh.position.y = y;
      mesh.userData = { stageIndex: idx };
      funnelGroup.add(mesh);
      tierMeshes.push(mesh);
      disposables.push(geo, mat);

      const rimGeo = new THREE.TorusGeometry(topR, 0.02, 10, 48);
      const rimMat = new THREE.MeshStandardMaterial({
        color: isDark ? 0xe2e8f0 : 0xffffff,
        roughness: 0.2,
        metalness: 0.8,
      });
      const rim = new THREE.Mesh(rimGeo, rimMat);
      rim.rotation.x = Math.PI / 2;
      rim.position.y = y + 0.25;
      funnelGroup.add(rim);
      disposables.push(rimGeo, rimMat);
    });

    // Plan 3D architectural sous l'entonnoir
    const baseGrid = new THREE.PolarGridHelper(
      2.9,
      10,
      4,
      64,
      isDark ? 0x2dd4bf : 0x4f46e5,
      isDark ? 0x1e293b : 0xcbd5e1,
    );
    baseGrid.position.y = -2.15;
    if (Array.isArray(baseGrid.material)) {
      baseGrid.material.forEach((m) => {
        m.transparent = true;
        m.opacity = isDark ? 0.32 : 0.42;
      });
    } else if (baseGrid.material) {
      baseGrid.material.transparent = true;
      baseGrid.material.opacity = isDark ? 0.32 : 0.42;
    }
    funnelGroup.add(baseGrid);
    disposables.push(baseGrid);

    const baseRingGeo = new THREE.TorusGeometry(2.9, 0.016, 10, 64);
    const baseRingMat = new THREE.MeshStandardMaterial({
      color: isDark ? 0x2dd4bf : 0x4f46e5,
      roughness: 0.25,
      metalness: 0.7,
      transparent: true,
      opacity: isDark ? 0.45 : 0.35,
    });
    const baseRing = new THREE.Mesh(baseRingGeo, baseRingMat);
    baseRing.rotation.x = Math.PI / 2;
    baseRing.position.y = -2.15;
    funnelGroup.add(baseRing);
    disposables.push(baseRingGeo, baseRingMat);

    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2(-99, -99);
    let activeIdx = -1;

    const handlePointerMove = (e) => {
      const rect = renderer.domElement.getBoundingClientRect();
      pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
      pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
      raycaster.setFromCamera(pointer, camera);
      const hits = raycaster.intersectObjects(tierMeshes, false);
      if (hits.length > 0) {
        const idx = hits[0].object.userData.stageIndex;
        activeIdx = idx;
        const stage = stagesRef.current[idx];
        renderer.domElement.style.cursor = 'pointer';
        if (stage) setHoveredStage(stage);
      } else {
        activeIdx = -1;
        renderer.domElement.style.cursor = 'default';
        setHoveredStage(null);
      }
    };

    const handlePointerLeave = () => {
      activeIdx = -1;
      renderer.domElement.style.cursor = 'default';
      setHoveredStage(null);
    };

    const handleClick = () => {
      if (activeIdx >= 0 && stagesRef.current[activeIdx]) {
        onSelectStage?.(stagesRef.current[activeIdx]);
      }
    };

    renderer.domElement.addEventListener('pointermove', handlePointerMove);
    renderer.domElement.addEventListener('pointerleave', handlePointerLeave);
    renderer.domElement.addEventListener('click', handleClick);

    const handleResize = () => {
      if (!container) return;
      const w = container.clientWidth || 480;
      const h = container.clientHeight || 320;
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
      renderer.setSize(w, h);
    };
    window.addEventListener('resize', handleResize);

    const onLost = (e) => {
      e.preventDefault();
      setContextLost(true);
    };
    const onRestored = () => setContextLost(false);
    renderer.domElement.addEventListener('webglcontextlost', onLost);
    renderer.domElement.addEventListener('webglcontextrestored', onRestored);

    let frameId = 0;
    let cancelled = false;
    const startMs = performance.now();

    function tick() {
      if (cancelled) return;
      const t = (performance.now() - startMs) / 1000;
      funnelGroup.rotation.y = Math.sin(t * 0.45) * 0.22;

      tierMeshes.forEach((mesh, idx) => {
        const isHit = idx === activeIdx;
        const targetScale = isHit ? 1.07 : 1.0;
        mesh.scale.x = THREE.MathUtils.lerp(mesh.scale.x, targetScale, 0.16);
        mesh.scale.z = THREE.MathUtils.lerp(mesh.scale.z, targetScale, 0.16);
        mesh.material.emissive.setHex(isHit ? 0xffffff : 0x000000);
        mesh.material.emissiveIntensity = isHit ? 0.14 : 0;
      });

      renderer.render(scene, camera);

      if (isSoftwareGl) {
        frameId = scheduleAfterDraw(renderer, tick);
      } else {
        frameId = requestAnimationFrame(tick);
      }
    }

    tick();

    return () => {
      cancelled = true;
      cancelAnimationFrame(frameId);
      clearTimeout(frameId);
      window.removeEventListener('resize', handleResize);
      renderer.domElement.removeEventListener('pointermove', handlePointerMove);
      renderer.domElement.removeEventListener('pointerleave', handlePointerLeave);
      renderer.domElement.removeEventListener('click', handleClick);
      renderer.domElement.removeEventListener('webglcontextlost', onLost);
      renderer.domElement.removeEventListener('webglcontextrestored', onRestored);
      disposables.forEach((d) => d.dispose());
      envTarget.dispose();
      renderer.dispose();
      if (renderer.domElement.parentNode === container) {
        container.removeChild(renderer.domElement);
      }
    };
  }, [isDark, onSelectStage]);

  if (contextLost) {
    return <PipelineFunnelFallback stageSummary={stageSummary} onSelectStage={onSelectStage} />;
  }

  return (
    <div className="relative w-full h-80 rounded-xl overflow-hidden border border-[var(--border-subtle)]">
      <div ref={mountRef} data-testid="dashboard-funnel-3d" className="w-full h-full" />
      <div className="absolute bottom-3 left-3 right-3 sm:right-auto sm:max-w-xs pointer-events-none bg-[var(--bg-surface-elevated)] border border-[var(--border-subtle)] rounded-xl px-3.5 py-2 shadow-md">
        {hoveredStage ? (
          <div>
            <div className="flex items-center gap-2 text-xs font-semibold text-[var(--text-primary)]">
              <span
                className="w-2.5 h-2.5 rounded-sm shrink-0"
                style={{ backgroundColor: hoveredStage.color }}
              />
              <span>{hoveredStage.label}</span>
            </div>
            <p className="mt-0.5 text-sm font-display font-semibold tabular-nums text-[var(--text-primary)]">
              {hoveredStage.count} leads · {formatMAD(hoveredStage.amount)}
            </p>
          </div>
        ) : (
          <p className="text-xs text-[var(--text-muted)]">
            Survolez une étape pour afficher le volume et le montant (MAD).
          </p>
        )}
      </div>
    </div>
  );
}
