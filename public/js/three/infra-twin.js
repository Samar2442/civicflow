import * as THREE from 'https://unpkg.com/three@0.170.0/build/three.module.js';

export async function initInfraTwin(containerId, endpointUrl, tooltipId) {
  const container = document.getElementById(containerId);
  const tooltip = document.getElementById(tooltipId);
  if (!container) return;

  let assets = [];
  try {
    const res = await fetch(endpointUrl, { headers: { Accept: 'application/json' } });
    const data = await res.json();
    assets = data.assets || [];
  } catch {
    assets = [];
  }

  if (assets.length === 0) {
    container.innerHTML = `
      <div class="d-flex flex-column align-items-center justify-content-center h-100 text-center p-4">
        <i class="bi bi-geo-alt fs-2 text-muted mb-2"></i>
        <div class="fw-semibold cf-text-navy">No Spatial Infrastructure Nodes Yet</div>
        <div class="small cf-text-slate">Register municipal assets with coordinates to populate the 3D Digital Twin.</div>
      </div>`;
    return;
  }

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  } catch {
    container.innerHTML = '<div class="p-4 text-center small cf-text-slate">WebGL unavailable. Use the 2D GIS Digital Twin Map.</div>';
    return;
  }

  const width = container.clientWidth || 500;
  const height = container.clientHeight || 300;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.setSize(width, height);
  container.innerHTML = '';
  container.appendChild(renderer.domElement);

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0xFFFFFF);

  const camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 100);
  camera.position.set(0, 8, 10);
  camera.lookAt(0, 0, 0);

  scene.add(new THREE.AmbientLight(0xFFFFFF, 1.3));
  const dir = new THREE.DirectionalLight(0xFFFFFF, 0.9);
  dir.position.set(5, 10, 5);
  scene.add(dir);

  const grid = new THREE.GridHelper(10, 10, 0xE5EAF1, 0xF1F5F9);
  scene.add(grid);

  const group = new THREE.Group();
  scene.add(group);

  // Normalize lat/lng onto [-4, 4] plane
  const lats = assets.map((a) => a.latitude);
  const lngs = assets.map((a) => a.longitude);
  const minLat = Math.min(...lats), maxLat = Math.max(...lats);
  const minLng = Math.min(...lngs), maxLng = Math.max(...lngs);
  const spanLat = Math.max(0.001, maxLat - minLat);
  const spanLng = Math.max(0.001, maxLng - minLng);

  const colorMap = {
    excellent: 0x16A36A,
    good: 0x2563EB,
    fair: 0xD5A72E,
    poor: 0xEA8A35,
    critical: 0xDC4444,
  };

  const interactiveMeshes = [];
  assets.slice(0, 60).forEach((asset) => {
    const x = (((asset.longitude - minLng) / spanLng) - 0.5) * 7.5;
    const z = (((asset.latitude - minLat) / spanLat) - 0.5) * 7.5;
    const h = asset.condition === 'critical' ? 1.6 : (asset.condition === 'poor' ? 1.1 : 0.7);
    const color = colorMap[asset.condition] ?? 0x315EFB;

    const pillar = new THREE.Mesh(
      new THREE.CylinderGeometry(0.16, 0.2, h, 16),
      new THREE.MeshStandardMaterial({ color, roughness: 0.35 })
    );
    pillar.position.set(x, h / 2, z);
    pillar.userData = asset;
    group.add(pillar);
    interactiveMeshes.push(pillar);
  });

  const raycaster = new THREE.Raycaster();
  const pointer = new THREE.Vector2();

  renderer.domElement.addEventListener('mousemove', (e) => {
    const rect = renderer.domElement.getBoundingClientRect();
    pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(pointer, camera);
    const hits = raycaster.intersectObjects(interactiveMeshes);
    if (tooltip) {
      if (hits.length > 0) {
        const a = hits[0].object.userData;
        tooltip.textContent = `${a.asset_code} — ${a.name} (${a.condition_label})`;
        tooltip.classList.remove('d-none');
      } else {
        tooltip.classList.add('d-none');
      }
    }
  });

  let animId = null;
  let visible = true;
  const animate = () => {
    if (!visible) return;
    if (!reducedMotion) {
      group.rotation.y += 0.0025;
    }
    renderer.render(scene, camera);
    if (!reducedMotion) animId = requestAnimationFrame(animate);
  };

  const obs = new IntersectionObserver((entries) => {
    visible = entries[0]?.isIntersecting ?? true;
    if (visible && !reducedMotion && !animId) animId = requestAnimationFrame(animate);
    else if (!visible && animId) { cancelAnimationFrame(animId); animId = null; }
  });
  obs.observe(container);

  window.addEventListener('pagehide', () => {
    if (animId) cancelAnimationFrame(animId);
    obs.disconnect();
    renderer.dispose();
  });

  animate();
}
