import { useEffect, useRef, useState } from 'react';
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';
import { getWebGLCapability, scheduleAfterDraw } from '../../../shared/three/webglCapabilities.js';
import { LoginFunnelFallback } from './LoginFunnelFallback.jsx';

const _dummy = new THREE.Object3D();
const _color = new THREE.Color();

export default function LoginFunnel3D() {
  const mountRef = useRef(null);
  const pointerRef = useRef({ x: 0, y: 0 });
  const [contextLost, setContextLost] = useState(false);

  useEffect(() => {
    const onPointerMove = (e) => {
      const nx = (e.clientX / Math.max(1, window.innerWidth)) * 2 - 1;
      const ny = (e.clientY / Math.max(1, window.innerHeight)) * 2 - 1;
      pointerRef.current.x = nx;
      pointerRef.current.y = ny;
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });
    return () => window.removeEventListener('pointermove', onPointerMove);
  }, []);

  useEffect(() => {
    const container = mountRef.current;
    if (!container) return undefined;

    const { available, isSoftwareGl } = getWebGLCapability();
    if (!available) return undefined;

    const width = container.clientWidth || 520;
    const height = container.clientHeight || 420;

    const scene = new THREE.Scene();
    const bgHex = 0x070d24;
    scene.background = new THREE.Color(bgHex);
    scene.fog = new THREE.FogExp2(bgHex, 0.028);

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 50);
    camera.position.set(0, 1.65, 9.8);
    camera.lookAt(0, -0.18, 0);

    const renderer = new THREE.WebGLRenderer({
      antialias: !isSoftwareGl,
      powerPreference: 'high-performance',
    });
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.22;
    renderer.setPixelRatio(isSoftwareGl ? 1 : Math.min(window.devicePixelRatio, 2));
    renderer.setSize(width, height);
    container.appendChild(renderer.domElement);

    const pmrem = new THREE.PMREMGenerator(renderer);
    const envTarget = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = envTarget.texture;
    pmrem.dispose();

    const hemiLight = new THREE.HemisphereLight(0xe0e7ff, 0x050816, 1.05);
    scene.add(hemiLight);

    const keyLight = new THREE.DirectionalLight(0xfff5e4, 1.9);
    keyLight.position.set(4.5, 7.5, 6);
    scene.add(keyLight);

    const rimLight = new THREE.DirectionalLight(0x2dd4bf, 1.15);
    rimLight.position.set(-5.5, 2.5, -4);
    scene.add(rimLight);

    const accentPoint = new THREE.PointLight(0x6366f1, 2.2, 12);
    accentPoint.position.set(0, 0.6, 2.8);
    scene.add(accentPoint);

    // Groupe principal : entonnoir + plan 3D architectural
    const funnelGroup = new THREE.Group();
    funnelGroup.position.set(0, 0.18, 0);
    scene.add(funnelGroup);

    const disposables = [];
    const tierRadii = [2.32, 1.92, 1.56, 1.24, 0.96, 0.72];
    const tierY = [1.82, 1.1, 0.38, -0.34, -1.06, -1.78];
    const tierColors = [0x3b82f6, 0x6366f1, 0x9333ea, 0xeab308, 0x10b981, 0xf43f5e];
    const tierMeshes = [];

    PIPELINE_STAGES.forEach((_, index) => {
      const topR = tierRadii[index];
      const botR = index < 5 ? tierRadii[index + 1] * 0.98 : 0.58;
      const y = tierY[index];
      const colorHex = tierColors[index];

      // Paroi conique satinée avec vernis haute brillance
      const coneGeo = new THREE.CylinderGeometry(topR, botR, 0.55, 44, 1, true);
      const coneMat = new THREE.MeshPhysicalMaterial({
        color: colorHex,
        roughness: 0.24,
        metalness: 0.48,
        clearcoat: 0.92,
        clearcoatRoughness: 0.12,
        transparent: true,
        opacity: 0.9,
        side: THREE.DoubleSide,
      });
      const cone = new THREE.Mesh(coneGeo, coneMat);
      cone.position.y = y;
      funnelGroup.add(cone);
      tierMeshes.push(cone);
      disposables.push(coneGeo, coneMat);

      // Disque interne profond
      const innerGeo = new THREE.CircleGeometry(botR * 0.96, 40);
      const innerMat = new THREE.MeshStandardMaterial({
        color: 0x09112b,
        roughness: 0.65,
        metalness: 0.25,
      });
      const inner = new THREE.Mesh(innerGeo, innerMat);
      inner.rotation.x = -Math.PI / 2;
      inner.position.y = y - 0.24;
      funnelGroup.add(inner);
      disposables.push(innerGeo, innerMat);

      // Anneau lumineux supérieur biseauté
      const rimGeo = new THREE.TorusGeometry(topR, 0.024, 12, 64);
      const rimMat = new THREE.MeshStandardMaterial({
        color: 0xf1f5f9,
        roughness: 0.14,
        metalness: 0.92,
        emissive: colorHex,
        emissiveIntensity: 0.28,
      });
      const rim = new THREE.Mesh(rimGeo, rimMat);
      rim.rotation.x = Math.PI / 2;
      rim.position.y = y + 0.275;
      funnelGroup.add(rim);
      disposables.push(rimGeo, rimMat);
    });

    // Plan 3D architectural sous l'entonnoir (grille polaire + disque réfléchissant + anneau orbital)
    const planeGroup = new THREE.Group();
    planeGroup.position.set(0, -2.36, 0);
    funnelGroup.add(planeGroup);

    const baseDiscGeo = new THREE.CircleGeometry(3.2, 64);
    const baseDiscMat = new THREE.MeshPhysicalMaterial({
      color: 0x0b1538,
      roughness: 0.22,
      metalness: 0.72,
      clearcoat: 0.6,
      transparent: true,
      opacity: 0.62,
    });
    const baseDisc = new THREE.Mesh(baseDiscGeo, baseDiscMat);
    baseDisc.rotation.x = -Math.PI / 2;
    planeGroup.add(baseDisc);
    disposables.push(baseDiscGeo, baseDiscMat);

    const polarGrid = new THREE.PolarGridHelper(3.2, 12, 5, 64, 0x2dd4bf, 0x334155);
    polarGrid.position.y = 0.01;
    if (Array.isArray(polarGrid.material)) {
      polarGrid.material.forEach((m) => {
        m.transparent = true;
        m.opacity = 0.28;
      });
    } else if (polarGrid.material) {
      polarGrid.material.transparent = true;
      polarGrid.material.opacity = 0.28;
    }
    planeGroup.add(polarGrid);
    disposables.push(polarGrid);

    const outerPlaneRingGeo = new THREE.TorusGeometry(3.2, 0.018, 10, 72);
    const outerPlaneRingMat = new THREE.MeshStandardMaterial({
      color: 0x2dd4bf,
      emissive: 0x14b8a6,
      emissiveIntensity: 0.4,
      roughness: 0.2,
      metalness: 0.85,
      transparent: true,
      opacity: 0.55,
    });
    const outerPlaneRing = new THREE.Mesh(outerPlaneRingGeo, outerPlaneRingMat);
    outerPlaneRing.rotation.x = Math.PI / 2;
    planeGroup.add(outerPlaneRing);
    disposables.push(outerPlaneRingGeo, outerPlaneRingMat);

    // Anneau orbital incliné subtil autour du centre du pipeline
    const orbitGeo = new THREE.TorusGeometry(2.55, 0.014, 10, 72);
    const orbitMat = new THREE.MeshStandardMaterial({
      color: 0x818cf8,
      emissive: 0x4f46e5,
      emissiveIntensity: 0.45,
      roughness: 0.2,
      metalness: 0.8,
      transparent: true,
      opacity: 0.45,
    });
    const orbitRing = new THREE.Mesh(orbitGeo, orbitMat);
    orbitRing.rotation.x = Math.PI * 0.42;
    orbitRing.rotation.y = 0.25;
    funnelGroup.add(orbitRing);
    disposables.push(orbitGeo, orbitMat);

    // Particules lumineuses (leads) circulant entre les 6 paliers
    const PARTICLE_COUNT = 64;
    const particleGeo = new THREE.SphereGeometry(0.056, 10, 10);
    const particleMat = new THREE.MeshStandardMaterial({
      color: 0xffffff,
      roughness: 0.12,
      metalness: 0.25,
      emissive: 0x2dd4bf,
      emissiveIntensity: 0.82,
    });
    const particles = new THREE.InstancedMesh(particleGeo, particleMat, PARTICLE_COUNT);
    particles.frustumCulled = false;

    const particleState = Array.from({ length: PARTICLE_COUNT }, (_, idx) => {
      _color.setHex(tierColors[idx % tierColors.length]);
      particles.setColorAt(idx, _color);
      return {
        phase: idx / PARTICLE_COUNT,
        speed: 0.075 + (idx % 4) * 0.015,
        angleOffset: (idx * 2.39996) % (Math.PI * 2),
        radialFactor: 0.56 + (idx % 3) * 0.14,
      };
    });
    if (particles.instanceColor) particles.instanceColor.needsUpdate = true;
    funnelGroup.add(particles);
    disposables.push(particleGeo, particleMat);

    let frameId = 0;
    let cancelled = false;
    const startMs = performance.now();
    let prevMs = startMs;

    const handleResize = () => {
      if (!container) return;
      const w = container.clientWidth || 520;
      const h = container.clientHeight || 420;
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
      renderer.setSize(w, h);
    };
    window.addEventListener('resize', handleResize);

    const handleLost = (e) => {
      e.preventDefault();
      setContextLost(true);
    };
    const handleRestored = () => setContextLost(false);
    renderer.domElement.addEventListener('webglcontextlost', handleLost);
    renderer.domElement.addEventListener('webglcontextrestored', handleRestored);

    let smoothRotY = 0;
    let smoothRotX = 0;

    function tick() {
      if (cancelled) return;
      const nowMs = performance.now();
      const delta = Math.min((nowMs - prevMs) / 1000, 0.1);
      const elapsed = (nowMs - startMs) / 1000;
      prevMs = nowMs;

      const targetY = pointerRef.current.x * 0.24;
      const targetX = pointerRef.current.y * 0.12;
      smoothRotY = THREE.MathUtils.damp(smoothRotY, targetY, 5, delta);
      smoothRotX = THREE.MathUtils.damp(smoothRotX, targetX, 5, delta);

      funnelGroup.rotation.y = smoothRotY + elapsed * 0.08;
      funnelGroup.rotation.x = smoothRotX;
      orbitRing.rotation.z = elapsed * 0.18;

      tierMeshes.forEach((mesh, idx) => {
        mesh.rotation.y = elapsed * (0.08 + idx * 0.02) * (idx % 2 === 0 ? 1 : -1);
      });

      for (let i = 0; i < PARTICLE_COUNT; i += 1) {
        const p = particleState[i];
        const t = (p.phase + elapsed * p.speed) % 1;
        const y = THREE.MathUtils.lerp(2.1, -2.02, t);
        const r = THREE.MathUtils.lerp(2.08, 0.58, t) * p.radialFactor;
        const a = p.angleOffset + elapsed * 0.78 + t * 3.9;
        _dummy.position.set(Math.cos(a) * r, y, Math.sin(a) * r);
        _dummy.scale.setScalar(0.85 + Math.sin(elapsed * 2.6 + i) * 0.22);
        _dummy.updateMatrix();
        particles.setMatrixAt(i, _dummy.matrix);
      }
      particles.instanceMatrix.needsUpdate = true;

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
      renderer.domElement.removeEventListener('webglcontextlost', handleLost);
      renderer.domElement.removeEventListener('webglcontextrestored', handleRestored);
      disposables.forEach((d) => d.dispose());
      envTarget.dispose();
      renderer.dispose();
      if (renderer.domElement.parentNode === container) {
        container.removeChild(renderer.domElement);
      }
    };
  }, []);

  if (contextLost) {
    return <LoginFunnelFallback />;
  }

  return (
    <div
      ref={mountRef}
      data-testid="login-funnel-3d"
      className="w-full h-full"
      aria-hidden="true"
    />
  );
}
