import * as THREE from 'https://unpkg.com/three@0.170.0/build/three.module.js';

export function initCivicHero(containerId) {
  const container = document.getElementById(containerId);
  if (!container) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
  } catch {
    container.innerHTML = '<div class="p-5 text-center text-muted small">3D Architectural Preview (WebGL unavailable)</div>';
    return;
  }

  const width = container.clientWidth || 560;
  const height = container.clientHeight || 420;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.setSize(width, height);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  container.innerHTML = '';
  container.appendChild(renderer.domElement);

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0xFAFCFB);

  const camera = new THREE.PerspectiveCamera(40, width / height, 0.1, 100);
  camera.position.set(11, 8.5, 11);
  camera.lookAt(0, 0.8, 0);

  // Soft Architectural Lighting
  const ambient = new THREE.AmbientLight(0xFFFFFF, 1.35);
  scene.add(ambient);

  const dirLight = new THREE.DirectionalLight(0xFFFFFF, 1.1);
  dirLight.position.set(10, 16, 8);
  dirLight.castShadow = true;
  dirLight.shadow.mapSize.width = 1024;
  dirLight.shadow.mapSize.height = 1024;
  scene.add(dirLight);

  const cityGroup = new THREE.Group();
  scene.add(cityGroup);

  // Base platform + emerald-tinted architectural grid
  const ground = new THREE.Mesh(
    new THREE.BoxGeometry(14, 0.3, 14),
    new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 0.9 })
  );
  ground.position.y = -0.15;
  ground.receiveShadow = true;
  cityGroup.add(ground);

  const grid = new THREE.GridHelper(14, 14, 0xD1E7DD, 0xE6ECE9);
  grid.position.y = 0.01;
  cityGroup.add(grid);

  // Green Infrastructure Zones
  const parkMat = new THREE.MeshStandardMaterial({ color: 0xD1FAE5, roughness: 0.85 });
  const parkZone = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.05, 3.2), parkMat);
  parkZone.position.set(-2.6, 0.025, 2.8);
  cityGroup.add(parkZone);

  // Clean White Architectural Buildings
  const buildingMat = new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 0.55, metalness: 0.05 });
  const accentMat = new THREE.MeshStandardMaterial({ color: 0xE9F7F2, roughness: 0.4 });
  const blocks = [
    [-3.2, -3.2, 1.4, 2.8, 1.4], [-1.2, -3.5, 1.2, 3.8, 1.2], [1.4, -3.2, 1.6, 2.1, 1.4],
    [-3.4, -0.8, 1.3, 1.9, 1.6], [-1.0, -1.0, 1.8, 4.4, 1.8], [2.2, -1.2, 1.4, 3.1, 1.3],
    [-3.0, 2.2, 1.5, 2.4, 1.3], [0.8, 2.4, 1.7, 2.9, 1.5], [3.2, 1.8, 1.3, 1.8, 1.3],
  ];

  blocks.forEach(([x, z, w, h, d], idx) => {
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), idx % 3 === 0 ? accentMat : buildingMat);
    mesh.position.set(x, h / 2, z);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    cityGroup.add(mesh);
  });

  // Roads & Bridge
  const roadMat = new THREE.MeshStandardMaterial({ color: 0xE2E8F0, roughness: 0.8 });
  const roadX = new THREE.Mesh(new THREE.BoxGeometry(13.5, 0.04, 0.9), roadMat);
  roadX.position.set(0, 0.02, 0.7);
  cityGroup.add(roadX);

  const roadZ = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.04, 13.5), roadMat);
  roadZ.position.set(0.3, 0.02, 0);
  cityGroup.add(roadZ);

  // Hooghly River-inspired geographic band
  const riverMat = new THREE.MeshStandardMaterial({ color: 0xDBEAFE, roughness: 0.25, metalness: 0.1 });
  const river = new THREE.Mesh(new THREE.BoxGeometry(2.3, 0.03, 14), riverMat);
  river.position.set(-2.5, 0.015, 0);
  cityGroup.add(river);

  // Howrah Bridge-inspired Cantilever Silhouette
  const bridgeMat = new THREE.MeshStandardMaterial({ color: 0x94A3B8, roughness: 0.45, metalness: 0.25 });
  const bridgeDeck = new THREE.Mesh(
    new THREE.BoxGeometry(4.2, 0.14, 0.95),
    new THREE.MeshStandardMaterial({ color: 0xCBD5E1, roughness: 0.5 })
  );
  bridgeDeck.position.set(-2.5, 0.48, 0.7);
  cityGroup.add(bridgeDeck);

  [-3.8, -1.2].forEach((tx) => {
    const tower = new THREE.Mesh(new THREE.BoxGeometry(0.18, 1.85, 0.95), bridgeMat);
    tower.position.set(tx, 1.38, 0.7);
    tower.castShadow = true;
    cityGroup.add(tower);
  });

  const trussMat = new THREE.LineBasicMaterial({ color: 0x475569, transparent: true, opacity: 0.75 });
  const trussGeom = new THREE.BufferGeometry().setFromPoints([
    new THREE.Vector3(-4.6, 0.55, 0.7),
    new THREE.Vector3(-3.8, 2.25, 0.7),
    new THREE.Vector3(-2.5, 1.45, 0.7),
    new THREE.Vector3(-1.2, 2.25, 0.7),
    new THREE.Vector3(-0.4, 0.55, 0.7),
  ]);
  cityGroup.add(new THREE.Line(trussGeom, trussMat));

  // Emerald & Blue GIS Signal Nodes
  const nodes = [];
  const nodePositions = [[-3.2, 3.1, -3.2], [-1.0, 4.7, -1.0], [2.2, 3.4, -1.2], [0.8, 3.2, 2.4], [-2.5, 0.8, 0.7]];
  const emeraldMat = new THREE.MeshStandardMaterial({ color: 0x087F5B, emissive: 0x087F5B, emissiveIntensity: 0.25 });
  const blueMat = new THREE.MeshStandardMaterial({ color: 0x2563EB, emissive: 0x2563EB, emissiveIntensity: 0.25 });

  nodePositions.forEach(([x, y, z], i) => {
    const node = new THREE.Mesh(new THREE.SphereGeometry(0.16, 16, 16), i % 2 === 0 ? emeraldMat : blueMat);
    node.position.set(x, y, z);
    node.userData.baseY = y;
    node.userData.phase = i * 1.1;
    cityGroup.add(node);
    nodes.push(node);
  });

  // Blue GIS Connection Lines
  const lineMat = new THREE.LineBasicMaterial({ color: 0x2563EB, transparent: true, opacity: 0.4 });
  for (let i = 0; i < nodePositions.length - 1; i++) {
    const geom = new THREE.BufferGeometry().setFromPoints([
      new THREE.Vector3(...nodePositions[i]),
      new THREE.Vector3(...nodePositions[i + 1]),
    ]);
    cityGroup.add(new THREE.Line(geom, lineMat));
  }

  let animId = null;
  let isVisible = true;
  let t = 0;

  const renderFrame = () => {
    if (!isVisible) return;
    if (!reducedMotion) {
      t += 0.012;
      cityGroup.rotation.y = Math.sin(t * 0.35) * 0.18 + 0.35;
      nodes.forEach((n) => {
        n.position.y = n.userData.baseY + Math.sin(t * 2 + n.userData.phase) * 0.12;
      });
    }
    renderer.render(scene, camera);
    if (!reducedMotion) {
      animId = requestAnimationFrame(renderFrame);
    }
  };

  const observer = new IntersectionObserver((entries) => {
    isVisible = entries[0]?.isIntersecting ?? true;
    if (isVisible && !reducedMotion && !animId) {
      animId = requestAnimationFrame(renderFrame);
    } else if (!isVisible && animId) {
      cancelAnimationFrame(animId);
      animId = null;
    }
  });
  observer.observe(container);

  const onResize = () => {
    const w = container.clientWidth || 560;
    const h = container.clientHeight || 420;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
    renderer.render(scene, camera);
  };
  window.addEventListener('resize', onResize);

  const cleanup = () => {
    if (animId) cancelAnimationFrame(animId);
    observer.disconnect();
    window.removeEventListener('resize', onResize);
    renderer.dispose();
  };
  window.addEventListener('pagehide', cleanup);

  renderFrame();
}
