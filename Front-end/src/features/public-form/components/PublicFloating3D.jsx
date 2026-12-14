import { useEffect, useRef, useState } from 'react';
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { getWebGLCapability, scheduleAfterDraw } from '../../../shared/three/webglCapabilities.js';
import { PublicFloatingFallback } from './PublicFloatingFallback.jsx';

export default function PublicFloating3D() {
  const mountRef = useRef(null);
  const [contextLost, setContextLost] = useState(false);

  useEffect(() => {
    const container = mountRef.current;
    if (!container) return undefined;

    const { available, isSoftwareGl } = getWebGLCapability();
    if (!available) return undefined;

    const width = container.clientWidth || 380;
    const height = container.clientHeight || 260;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x091026);

    const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 40);
    camera.position.set(0, 0.4, 6.2);

    const renderer = new THREE.WebGLRenderer({
      antialias: !isSoftwareGl,
      powerPreference: 'high-performance',
    });
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;
    renderer.setPixelRatio(isSoftwareGl ? 1 : Math.min(window.devicePixelRatio, 2));
    renderer.setSize(width, height);
    container.appendChild(renderer.domElement);

    const pmrem = new THREE.PMREMGenerator(renderer);
    const envTarget = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = envTarget.texture;
    pmrem.dispose();

    const hemi = new THREE.HemisphereLight(0xe0e7ff, 0x091026, 0.95);
    scene.add(hemi);
    const dir = new THREE.DirectionalLight(0xffffff, 1.5);
    dir.position.set(4, 6, 5);
    scene.add(dir);

    const disposables = [];
    const group = new THREE.Group();
    scene.add(group);

    // 3 formes géométriques calmes flottantes
    const icoGeo = new THREE.IcosahedronGeometry(0.92, 0);
    const icoMat = new THREE.MeshPhysicalMaterial({
      color: 0x6366f1,
      roughness: 0.22,
      metalness: 0.35,
      clearcoat: 0.85,
    });
    const ico = new THREE.Mesh(icoGeo, icoMat);
    ico.position.set(-1.05, 0.15, 0);
    group.add(ico);
    disposables.push(icoGeo, icoMat);

    const torusGeo = new THREE.TorusGeometry(0.68, 0.22, 18, 48);
    const torusMat = new THREE.MeshPhysicalMaterial({
      color: 0x14b8a6,
      roughness: 0.24,
      metalness: 0.45,
      clearcoat: 0.8,
    });
    const torus = new THREE.Mesh(torusGeo, torusMat);
    torus.position.set(1.15, -0.25, -0.3);
    group.add(torus);
    disposables.push(torusGeo, torusMat);

    const sphereGeo = new THREE.SphereGeometry(0.38, 24, 24);
    const sphereMat = new THREE.MeshStandardMaterial({
      color: 0x38bdf8,
      roughness: 0.2,
      metalness: 0.6,
    });
    const sphere = new THREE.Mesh(sphereGeo, sphereMat);
    sphere.position.set(0.25, 0.95, 0.3);
    group.add(sphere);
    disposables.push(sphereGeo, sphereMat);

    let frameId = 0;
    let cancelled = false;
    const startMs = performance.now();

    const handleResize = () => {
      if (!container) return;
      const w = container.clientWidth || 380;
      const h = container.clientHeight || 260;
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

    function tick() {
      if (cancelled) return;
      const t = (performance.now() - startMs) / 1000;

      ico.rotation.y = t * 0.35;
      ico.rotation.x = t * 0.2;
      ico.position.y = 0.15 + Math.sin(t * 1.1) * 0.14;

      torus.rotation.x = t * 0.4;
      torus.rotation.y = -t * 0.28;
      torus.position.y = -0.25 + Math.cos(t * 0.95) * 0.12;

      sphere.position.y = 0.95 + Math.sin(t * 1.4 + 1.2) * 0.12;
      sphere.position.x = 0.25 + Math.cos(t * 0.7) * 0.1;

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
      renderer.domElement.removeEventListener('webglcontextlost', onLost);
      renderer.domElement.removeEventListener('webglcontextrestored', onRestored);
      disposables.forEach((d) => d.dispose());
      envTarget.dispose();
      renderer.dispose();
      if (renderer.domElement.parentNode === container) {
        container.removeChild(renderer.domElement);
      }
    };
  }, []);

  if (contextLost) {
    return <PublicFloatingFallback />;
  }

  return (
    <div
      ref={mountRef}
      data-testid="public-floating-3d"
      className="w-full h-full"
      aria-hidden="true"
    />
  );
}
