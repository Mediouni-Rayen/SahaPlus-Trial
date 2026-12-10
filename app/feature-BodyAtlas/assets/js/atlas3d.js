/*
 * Saha+ — Native 3D Interactive Body Atlas Engine (Three.js)
 *
 * Powers two modes:
 *  1) Full 3D Human Body Atlas (#atlas3dStage) with translucent anatomical shell,
 *     animated 3D organs, orbit/zoom, camera presets, X-ray slider, system layers,
 *     two-way card/3D hover sync, and 3D clinical severity heatmap.
 *  2) Single-Organ 3D Showcase (#organ3dStage) on each organ's dedicated detail page.
 */
(() => {
  'use strict';

  const THREE_CDNS = [
    'https://cdn.jsdelivr.net/npm/three@0.160.0/+esm',
    'https://esm.sh/three@0.160.0',
  ];

  async function loadThree() {
    for (const url of THREE_CDNS) {
      try {
        const mod = await import(url);
        if (mod && mod.Scene) return mod;
      } catch (_) {
        // try next CDN
      }
    }
    return null;
  }

  function hasWebGL() {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
    } catch (_) {
      return false;
    }
  }

  // Color palette aligned with Saha+ botanical design tokens
  const SYSTEM_COLORS = {
    vital:    { base: 0xc95d4a, emissive: 0x5c1f16 },
    nervous:  { base: 0x4b7f62, emissive: 0x1a3b2a },
    muscular: { base: 0xc9794a, emissive: 0x572f14 },
  };

  const HEATMAP_COLORS = {
    low:    { base: 0x347443, emissive: 0x1d4d2a },
    medium: { base: 0xe0a100, emissive: 0x7a5200 },
    high:   { base: 0xd63b30, emissive: 0x8f1810 },
  };

  // Accurate 3D positions inside the sculpted human body (body height spans Y = -1.78 to +1.86)
  const ORGAN_3D_POSITIONS = {
    brain:   [0.00,  1.56,  0.00],
    eyes:    [0.00,  1.43,  0.20],
    lungs:   [0.00,  0.76,  0.02],
    heart:   [0.07,  0.70,  0.09],
    liver:   [-0.14, 0.36,  0.08],
    stomach: [0.13,  0.30,  0.09],
    kidneys: [0.00,  0.14, -0.11],
    joints:  [-0.19, -0.84, 0.04],
  };

  // Map any custom Back Office organ's 2D SVG (hotspot_x, hotspot_y) into 3D space
  function fallbackPosFromSvg(organ) {
    const x = ((Number(organ.hotspotX ?? 150) - 150) / 150) * 0.42;
    const y = 1.72 - (Number(organ.hotspotY ?? 300) / 600) * 3.35;
    return [x, y, 0.12];
  }

  /* =========================================================================
   * Sculpted 3D Organ Mesh Builders
   * ========================================================================= */
  function makeOrganMaterial(THREE, colorHex, emissiveHex, roughness = 0.38) {
    return new THREE.MeshPhysicalMaterial({
      color: colorHex,
      emissive: emissiveHex,
      emissiveIntensity: 0.25,
      roughness,
      metalness: 0.04,
      clearcoat: 0.35,
      clearcoatRoughness: 0.28,
      transparent: true,
      opacity: 0.96,
    });
  }

  function buildOrganMesh(THREE, slug, system) {
    const group = new THREE.Group();
    const palette = SYSTEM_COLORS[system] || SYSTEM_COLORS.vital;

    if (slug === 'brain') {
      const mat = makeOrganMaterial(THREE, 0xd8a898, 0x4d2a20, 0.48);
      const left = new THREE.Mesh(new THREE.SphereGeometry(0.115, 24, 20), mat);
      left.scale.set(0.86, 0.95, 1.15);
      left.position.set(-0.06, 0.02, 0);
      const right = left.clone();
      right.position.x = 0.06;
      const cerebellum = new THREE.Mesh(new THREE.SphereGeometry(0.065, 18, 14), mat);
      cerebellum.scale.set(1.3, 0.72, 0.85);
      cerebellum.position.set(0, -0.07, -0.06);
      const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.024, 0.02, 0.1, 12), mat);
      stem.position.set(0, -0.12, -0.02);
      group.add(left, right, cerebellum, stem);
    } else if (slug === 'eyes') {
      const scleraMat = makeOrganMaterial(THREE, 0xf7f5ef, 0x243b2e, 0.15);
      const irisMat = makeOrganMaterial(THREE, 0x2f6b4b, 0x163826, 0.18);
      [-0.072, 0.072].forEach((x) => {
        const eye = new THREE.Mesh(new THREE.SphereGeometry(0.036, 18, 16), scleraMat);
        eye.position.set(x, 0, 0);
        const iris = new THREE.Mesh(new THREE.SphereGeometry(0.019, 14, 12), irisMat);
        iris.position.set(x, 0, 0.027);
        group.add(eye, iris);
      });
    } else if (slug === 'heart') {
      const mat = makeOrganMaterial(THREE, 0xc8453b, 0x5c110c, 0.30);
      const body = new THREE.Mesh(new THREE.SphereGeometry(0.095, 24, 20), mat);
      body.scale.set(0.92, 1.12, 0.85);
      body.rotation.z = -0.25;
      const apex = new THREE.Mesh(new THREE.ConeGeometry(0.072, 0.12, 18), mat);
      apex.rotation.z = Math.PI - 0.25;
      apex.position.set(0.02, -0.075, 0);
      const aorta = new THREE.Mesh(new THREE.TorusGeometry(0.048, 0.018, 12, 20, Math.PI * 1.1), mat);
      aorta.position.set(-0.01, 0.085, -0.01);
      aorta.rotation.z = 0.2;
      group.add(body, apex, aorta);
    } else if (slug === 'lungs') {
      const mat = makeOrganMaterial(THREE, 0xd48b84, 0x4c2020, 0.45);
      const leftLung = new THREE.Mesh(new THREE.CapsuleGeometry(0.088, 0.19, 12, 20), mat);
      leftLung.scale.set(0.95, 1.05, 0.78);
      leftLung.position.set(-0.145, 0, 0);
      leftLung.rotation.z = 0.08;
      const rightLung = new THREE.Mesh(new THREE.CapsuleGeometry(0.094, 0.20, 12, 20), mat);
      rightLung.scale.set(0.95, 1.05, 0.78);
      rightLung.position.set(0.145, 0.01, 0);
      rightLung.rotation.z = -0.08;
      const trachea = new THREE.Mesh(new THREE.CylinderGeometry(0.022, 0.024, 0.19, 14), mat);
      trachea.position.set(0, 0.16, -0.01);
      group.add(leftLung, rightLung, trachea);
    } else if (slug === 'liver') {
      const mat = makeOrganMaterial(THREE, 0x9b4634, 0x3b140d, 0.32);
      const main = new THREE.Mesh(new THREE.SphereGeometry(0.11, 22, 18), mat);
      main.scale.set(1.42, 0.72, 0.85);
      main.rotation.z = 0.22;
      const lobe = new THREE.Mesh(new THREE.ConeGeometry(0.072, 0.18, 16), mat);
      lobe.rotation.z = -Math.PI / 2 + 0.18;
      lobe.position.set(0.11, 0.02, 0);
      group.add(main, lobe);
    } else if (slug === 'stomach') {
      const mat = makeOrganMaterial(THREE, 0xd88e64, 0x4e2612, 0.36);
      const curve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(-0.04, 0.11, 0),
        new THREE.Vector3(0.05, 0.05, 0.02),
        new THREE.Vector3(0.07, -0.05, 0.01),
        new THREE.Vector3(-0.03, -0.09, 0),
        new THREE.Vector3(-0.10, -0.04, -0.01),
      ]);
      const tube = new THREE.Mesh(new THREE.TubeGeometry(curve, 24, 0.052, 16, false), mat);
      group.add(tube);
    } else if (slug === 'kidneys') {
      const mat = makeOrganMaterial(THREE, 0x8f4048, 0x381217, 0.34);
      [-0.125, 0.125].forEach((x, idx) => {
        const kidney = new THREE.Mesh(new THREE.CapsuleGeometry(0.042, 0.072, 10, 16), mat);
        kidney.scale.set(0.88, 1.0, 0.72);
        kidney.position.set(x, idx === 0 ? 0.02 : -0.01, 0);
        kidney.rotation.z = idx === 0 ? -0.18 : 0.18;
        group.add(kidney);
      });
    } else if (slug === 'joints') {
      const mat = makeOrganMaterial(THREE, 0xc9794a, 0x52290e, 0.32);
      const ring1 = new THREE.Mesh(new THREE.TorusGeometry(0.088, 0.022, 14, 24), mat);
      ring1.rotation.x = Math.PI / 2;
      const core1 = new THREE.Mesh(new THREE.SphereGeometry(0.055, 18, 14), mat);
      const mirror = new THREE.Group();
      mirror.position.set(0.38, 0, 0);
      mirror.add(ring1.clone(), core1.clone());
      group.add(ring1, core1, mirror);
    } else {
      // Dynamic glowing marker for any custom organ added in Back Office
      const mat = makeOrganMaterial(THREE, palette.base, palette.emissive, 0.30);
      const orb = new THREE.Mesh(new THREE.IcosahedronGeometry(0.075, 2), mat);
      const halo = new THREE.Mesh(
        new THREE.TorusGeometry(0.105, 0.012, 10, 24),
        makeOrganMaterial(THREE, 0x1f4a35, 0x12301f, 0.4)
      );
      group.add(orb, halo);
    }

    return group;
  }

  /* =========================================================================
   * Sculpted Translucent 3D Human Body Shell
   * ========================================================================= */
  function buildHumanShell(THREE) {
    const bodyGroup = new THREE.Group();

    const shellMat = new THREE.MeshPhysicalMaterial({
      color: 0xd4e4cb,
      emissive: 0x1f4a35,
      emissiveIntensity: 0.08,
      roughness: 0.35,
      metalness: 0.05,
      transmission: 0.15,
      transparent: true,
      opacity: 0.34,
      depthWrite: false,
      side: THREE.FrontSide,
    });

    const wireMat = new THREE.MeshBasicMaterial({
      color: 0x3f7a4a,
      wireframe: true,
      transparent: true,
      opacity: 0.08,
      depthWrite: false,
    });

    function addPart(geo, pos = [0, 0, 0], rot = [0, 0, 0], scale = [1, 1, 1], withWire = false) {
      const m = new THREE.Mesh(geo, shellMat);
      m.position.set(...pos);
      m.rotation.set(...rot);
      m.scale.set(...scale);
      bodyGroup.add(m);
      if (withWire) {
        const w = new THREE.Mesh(geo, wireMat);
        w.position.copy(m.position);
        w.rotation.copy(m.rotation);
        w.scale.copy(m.scale);
        bodyGroup.add(w);
      }
      return m;
    }

    // Head & Neck
    addPart(new THREE.SphereGeometry(0.225, 28, 24), [0, 1.50, 0], [0, 0, 0], [0.92, 1.12, 0.98], true);
    addPart(new THREE.CylinderGeometry(0.088, 0.102, 0.22, 18), [0, 1.22, -0.01]);

    // Sculpted Torso via LatheGeometry (shoulders -> chest -> waist -> hips)
    const torsoPts = [
      new THREE.Vector2(0.01, -0.18),
      new THREE.Vector2(0.24, -0.12),
      new THREE.Vector2(0.32,  0.02),
      new THREE.Vector2(0.27,  0.24),
      new THREE.Vector2(0.29,  0.46),
      new THREE.Vector2(0.35,  0.76),
      new THREE.Vector2(0.37,  0.98),
      new THREE.Vector2(0.22,  1.12),
      new THREE.Vector2(0.11,  1.15),
    ];
    const torsoGeo = new THREE.LatheGeometry(torsoPts, 32);
    addPart(torsoGeo, [0, 0.0, 0], [0, 0, 0], [1.0, 1.0, 0.64], true);

    // Subtle internal spine & ribcage guide lines (visible in X-ray mode)
    const spineMat = new THREE.MeshStandardMaterial({
      color: 0x6f9a5b,
      transparent: true,
      opacity: 0.28,
      roughness: 0.6,
    });
    const spine = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.03, 1.12, 12), spineMat);
    spine.position.set(0, 0.56, -0.14);
    bodyGroup.add(spine);

    for (let i = 0; i < 5; i++) {
      const rib = new THREE.Mesh(new THREE.TorusGeometry(0.235 - i * 0.012, 0.008, 8, 28, Math.PI * 1.55), spineMat);
      rib.position.set(0, 0.94 - i * 0.11, -0.02);
      rib.rotation.x = Math.PI / 2;
      rib.rotation.z = -Math.PI * 0.775;
      rib.scale.set(1.05, 0.72, 1);
      bodyGroup.add(rib);
    }

    // Arms (Left & Right)
    [-1, 1].forEach((side) => {
      // Shoulder cap
      addPart(new THREE.SphereGeometry(0.105, 16, 14), [side * 0.40, 1.00, 0]);
      // Upper arm
      addPart(new THREE.CapsuleGeometry(0.072, 0.36, 10, 16), [side * 0.45, 0.72, 0], [0, 0, side * 0.11]);
      // Forearm
      addPart(new THREE.CapsuleGeometry(0.058, 0.36, 10, 16), [side * 0.51, 0.31, 0.02], [0.05, 0, side * 0.07]);
      // Hand
      addPart(new THREE.SphereGeometry(0.062, 14, 12), [side * 0.54, 0.05, 0.04], [0, 0, 0], [0.75, 1.35, 0.55]);

      // Thigh
      addPart(new THREE.CapsuleGeometry(0.115, 0.52, 12, 18), [side * 0.18, -0.44, 0], [0, 0, -side * 0.04], [1, 1, 0.95]);
      // Knee
      addPart(new THREE.SphereGeometry(0.088, 14, 12), [side * 0.19, -0.84, 0.02]);
      // Calf
      addPart(new THREE.CapsuleGeometry(0.078, 0.54, 12, 18), [side * 0.19, -1.24, -0.01]);
      // Foot
      addPart(new THREE.SphereGeometry(0.075, 14, 12), [side * 0.19, -1.64, 0.08], [0, 0, 0], [0.82, 0.55, 1.55]);
    });

    // Subtle botanical ground ring
    const ringGeo = new THREE.RingGeometry(0.62, 0.72, 48);
    const ringMat = new THREE.MeshBasicMaterial({
      color: 0x3f7a4a,
      transparent: true,
      opacity: 0.22,
      side: THREE.DoubleSide,
    });
    const baseRing = new THREE.Mesh(ringGeo, ringMat);
    baseRing.rotation.x = -Math.PI / 2;
    baseRing.position.y = -1.72;
    bodyGroup.add(baseRing);

    return { bodyGroup, shellMat, wireMat, spineMat };
  }

  /* =========================================================================
   * Shared Orbit + Zoom Controller (Zero External Dependencies)
   * ========================================================================= */
  function attachOrbitControls(domEl, state, opts = {}) {
    let dragging = false;
    let pointerDownPos = { x: 0, y: 0 };
    let lastPos = { x: 0, y: 0 };
    let moved = false;

    const minDist = opts.minDist ?? 2.3;
    const maxDist = opts.maxDist ?? 6.2;

    domEl.addEventListener('pointerdown', (e) => {
      dragging = true;
      moved = false;
      pointerDownPos = { x: e.clientX, y: e.clientY };
      lastPos = { x: e.clientX, y: e.clientY };
      domEl.setPointerCapture?.(e.pointerId);
    });

    domEl.addEventListener('pointermove', (e) => {
      if (!dragging) return;
      const dx = e.clientX - lastPos.x;
      const dy = e.clientY - lastPos.y;
      lastPos = { x: e.clientX, y: e.clientY };
      if (Math.hypot(e.clientX - pointerDownPos.x, e.clientY - pointerDownPos.y) > 4) {
        moved = true;
      }
      state.targetTheta -= dx * 0.009;
      state.targetPhi = Math.max(0.45, Math.min(2.55, state.targetPhi - dy * 0.007));
      state.autoRotate = false;
      opts.onUserInteract?.();
    });

    const endDrag = () => { dragging = false; };
    domEl.addEventListener('pointerup', endDrag);
    domEl.addEventListener('pointercancel', endDrag);

    domEl.addEventListener('wheel', (e) => {
      e.preventDefault();
      state.targetRadius = Math.max(minDist, Math.min(maxDist, state.targetRadius + e.deltaY * 0.0028));
    }, { passive: false });

    return {
      wasDrag: () => moved,
    };
  }

  /* =========================================================================
   * MODE 1: Full 3D Human Body Atlas (#atlas3dStage)
   * ========================================================================= */
  async function initFullAtlas3D(container) {
    const dataEl = document.getElementById('atlas3dData');
    if (!dataEl) return;

    let organs = [];
    try {
      organs = JSON.parse(dataEl.textContent || '[]');
    } catch (_) {
      return;
    }

    const fallbackTo2D = () => {
      const btn2d = document.querySelector('[data-view-mode="2d"]');
      if (btn2d) btn2d.click();
    };

    if (!hasWebGL()) {
      fallbackTo2D();
      return;
    }

    const THREE = await loadThree();
    if (!THREE) {
      fallbackTo2D();
      return;
    }

    const canvasWrap = container.querySelector('.atlas3d-canvas');
    const tooltip = container.querySelector('.atlas3d-tooltip');
    const loadingEl = container.querySelector('.atlas3d-loading');
    if (!canvasWrap) return;

    const width = canvasWrap.clientWidth || 440;
    const height = canvasWrap.clientHeight || 520;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 40);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    canvasWrap.innerHTML = '';
    canvasWrap.appendChild(renderer.domElement);
    if (loadingEl) loadingEl.hidden = true;

    // Warm studio lighting matching Saha+ cream & forest aesthetic
    scene.add(new THREE.AmbientLight(0xf6f1e7, 1.15));
    const keyLight = new THREE.DirectionalLight(0xfffaf0, 1.55);
    keyLight.position.set(3.2, 4.5, 4.0);
    scene.add(keyLight);
    const rimLight = new THREE.DirectionalLight(0x6f9a5b, 0.95);
    rimLight.position.set(-3.5, 1.8, -3.2);
    scene.add(rimLight);
    const fillLight = new THREE.PointLight(0xc9794a, 0.55, 10);
    fillLight.position.set(0, -1.2, 2.6);
    scene.add(fillLight);

    const root = new THREE.Group();
    scene.add(root);

    const { bodyGroup, shellMat, wireMat, spineMat } = buildHumanShell(THREE);
    root.add(bodyGroup);

    // Build all organs from MySQL JSON payload
    const organEntries = new Map(); // slug -> { organ, group, meshes, basePos, baseScale }
    const pickTargets = [];

    organs.forEach((organ) => {
      const slug = organ.slug;
      const pos = ORGAN_3D_POSITIONS[slug] || fallbackPosFromSvg(organ);
      const group = buildOrganMesh(THREE, slug, organ.system);
      group.position.set(pos[0], pos[1], pos[2]);
      group.userData = { slug, organ };

      const meshes = [];
      group.traverse((child) => {
        if (child.isMesh) {
          child.material = child.material.clone();
          child.userData = {
            slug,
            organ,
            origColor: child.material.color.getHex(),
            origEmissive: child.material.emissive.getHex(),
          };
          meshes.push(child);
          pickTargets.push(child);
        }
      });

      root.add(group);
      organEntries.set(slug, {
        organ,
        group,
        meshes,
        basePos: new THREE.Vector3(pos[0], pos[1], pos[2]),
      });
    });

    // Camera orbit state
    const orbit = {
      theta: 0.18,
      phi: 1.46,
      radius: 4.55,
      targetTheta: 0.18,
      targetPhi: 1.46,
      targetRadius: 4.55,
      lookY: 0.10,
      targetLookY: 0.10,
      autoRotate: true,
    };

    const autoBtn = container.querySelector('[data-3d-action="autorotate"]');
    const syncAutoBtn = () => {
      if (autoBtn) {
        autoBtn.classList.toggle('is-active', orbit.autoRotate);
        autoBtn.setAttribute('aria-pressed', String(orbit.autoRotate));
      }
    };
    syncAutoBtn();

    const controls = attachOrbitControls(renderer.domElement, orbit, {
      onUserInteract: syncAutoBtn,
    });

    // Camera presets
    const PRESETS = {
      front: { theta: 0.0,            phi: 1.46, radius: 4.55, lookY: 0.10 },
      back:  { theta: Math.PI,        phi: 1.46, radius: 4.55, lookY: 0.10 },
      left:  { theta: -Math.PI / 2,   phi: 1.46, radius: 4.55, lookY: 0.10 },
      right: { theta: Math.PI / 2,    phi: 1.46, radius: 4.55, lookY: 0.10 },
      reset: { theta: 0.18,           phi: 1.46, radius: 4.55, lookY: 0.10 },
    };

    container.querySelectorAll('[data-3d-preset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const p = PRESETS[btn.dataset['3dPreset']];
        if (!p) return;
        orbit.targetTheta = p.theta;
        orbit.targetPhi = p.phi;
        orbit.targetRadius = p.radius;
        orbit.targetLookY = p.lookY;
        orbit.autoRotate = btn.dataset['3dPreset'] === 'reset';
        syncAutoBtn();
      });
    });

    autoBtn?.addEventListener('click', () => {
      orbit.autoRotate = !orbit.autoRotate;
      syncAutoBtn();
    });

    // X-Ray opacity slider
    const xraySlider = container.querySelector('#atlas3dXray');
    const applyXray = (val) => {
      const opacity = Math.max(0.08, Math.min(0.75, Number(val) / 100));
      shellMat.opacity = opacity;
      wireMat.opacity = Math.max(0.03, (0.75 - opacity) * 0.22);
      spineMat.opacity = Math.max(0.12, (0.85 - opacity) * 0.55);
    };
    if (xraySlider) {
      applyXray(xraySlider.value);
      xraySlider.addEventListener('input', () => applyXray(xraySlider.value));
    }

    // Active layer, hover, and clinical heatmap state
    let activeLayer = 'all';
    let hoveredSlug = null;
    let externalHighlightSlug = null;
    let heatmap = {}; // { slug: 'low' | 'medium' | 'high' }

    const updateOrganVisuals = (elapsed) => {
      organEntries.forEach((entry, slug) => {
        const inLayer = activeLayer === 'all' || entry.organ.system === activeLayer;
        const isHighlighted = slug === hoveredSlug || slug === externalHighlightSlug;
        const heatLevel = heatmap[slug] || null;

        // Subtle biological animations
        let scaleMult = isHighlighted ? 1.16 : 1.0;
        if (slug === 'heart') {
          const beat = Math.pow(Math.max(0, Math.sin(elapsed * 4.4)), 6) * 0.085
                     + Math.pow(Math.max(0, Math.sin(elapsed * 4.4 - 0.55)), 8) * 0.045;
          scaleMult += beat;
        } else if (slug === 'lungs') {
          const breath = Math.sin(elapsed * 1.45) * 0.045;
          entry.group.scale.set(
            scaleMult * (1 + breath),
            scaleMult * (1 + breath * 0.5),
            scaleMult * (1 + breath)
          );
        } else if (heatLevel === 'high') {
          scaleMult += Math.sin(elapsed * 6.0) * 0.07;
        }

        if (slug !== 'lungs') {
          entry.group.scale.setScalar(scaleMult);
        }

        entry.meshes.forEach((mesh) => {
          const mat = mesh.material;
          if (heatLevel && HEATMAP_COLORS[heatLevel]) {
            mat.color.setHex(HEATMAP_COLORS[heatLevel].base);
            mat.emissive.setHex(HEATMAP_COLORS[heatLevel].emissive);
            mat.emissiveIntensity = heatLevel === 'high'
              ? 0.65 + Math.sin(elapsed * 6.0) * 0.35
              : (isHighlighted ? 0.85 : 0.52);
            mat.opacity = 1.0;
          } else {
            mat.color.setHex(mesh.userData.origColor);
            mat.emissive.setHex(isHighlighted ? 0x1f4a35 : mesh.userData.origEmissive);
            mat.emissiveIntensity = isHighlighted ? 0.85 : (inLayer ? 0.25 : 0.05);
            mat.opacity = inLayer ? 0.96 : 0.14;
          }
        });
      });
    };

    // Raycasting for hover tooltip & click navigation
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2(-9, -9);

    const setCardHighlight = (slug, on) => {
      document.querySelectorAll(`[data-organ-card="${slug}"], [data-organ="${slug}"]`).forEach((el) => {
        el.classList.toggle('is-highlighted', on);
      });
    };

    const showTooltip = (organ, clientX, clientY) => {
      if (!tooltip) return;
      const rect = container.getBoundingClientRect();
      const heat = heatmap[organ.slug];
      const heatTag = heat ? ` · <strong class="atlas3d-tip__heat atlas3d-tip__heat--${heat}">${heat.toUpperCase()}</strong>` : '';
      tooltip.innerHTML =
        `<div class="atlas3d-tip__name">${organ.name}</div>` +
        `<div class="atlas3d-tip__meta">${organ.specialty} · ${organ.symptomCount} symptom${organ.symptomCount === 1 ? '' : 's'}${heatTag}</div>` +
        `<div class="atlas3d-tip__cta">Click to open organ page →</div>`;
      tooltip.hidden = false;
      const x = Math.min(rect.width - 210, Math.max(12, clientX - rect.left + 14));
      const y = Math.max(12, clientY - rect.top - 16);
      tooltip.style.transform = `translate(${x}px, ${y}px)`;
    };

    const hideTooltip = () => {
      if (tooltip) tooltip.hidden = true;
    };

    renderer.domElement.addEventListener('pointermove', (e) => {
      const rect = renderer.domElement.getBoundingClientRect();
      pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
      pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;

      raycaster.setFromCamera(pointer, camera);
      const hits = raycaster.intersectObjects(pickTargets, false);
      const hit = hits.find((h) => {
        const org = h.object.userData.organ;
        return activeLayer === 'all' || org.system === activeLayer || heatmap[org.slug];
      });

      const nextSlug = hit ? hit.object.userData.slug : null;
      if (nextSlug !== hoveredSlug) {
        if (hoveredSlug) setCardHighlight(hoveredSlug, false);
        hoveredSlug = nextSlug;
        if (hoveredSlug) setCardHighlight(hoveredSlug, true);
      }

      if (hit) {
        renderer.domElement.style.cursor = 'pointer';
        showTooltip(hit.object.userData.organ, e.clientX, e.clientY);
      } else {
        renderer.domElement.style.cursor = 'grab';
        hideTooltip();
      }
    });

    renderer.domElement.addEventListener('pointerleave', () => {
      if (hoveredSlug) setCardHighlight(hoveredSlug, false);
      hoveredSlug = null;
      hideTooltip();
    });

    renderer.domElement.addEventListener('click', () => {
      if (controls.wasDrag() || !hoveredSlug) return;
      const entry = organEntries.get(hoveredSlug);
      if (entry && entry.organ.url) {
        window.location.href = entry.organ.url;
      }
    });

    // ResizeObserver for crisp responsive rendering
    const onResize = () => {
      const w = canvasWrap.clientWidth || 440;
      const h = canvasWrap.clientHeight || 520;
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
      renderer.setSize(w, h);
    };
    if (window.ResizeObserver) {
      new ResizeObserver(onResize).observe(canvasWrap);
    } else {
      window.addEventListener('resize', onResize);
    }

    // Animation loop
    const clock = new THREE.Clock();
    const animate = () => {
      requestAnimationFrame(animate);
      const dt = Math.min(clock.getDelta(), 0.05);
      const elapsed = clock.elapsedTime;

      if (orbit.autoRotate && !hoveredSlug && !externalHighlightSlug) {
        orbit.targetTheta += dt * 0.24;
      }

      orbit.theta += (orbit.targetTheta - orbit.theta) * 0.09;
      orbit.phi += (orbit.targetPhi - orbit.phi) * 0.09;
      orbit.radius += (orbit.targetRadius - orbit.radius) * 0.09;
      orbit.lookY += (orbit.targetLookY - orbit.lookY) * 0.09;

      camera.position.set(
        orbit.radius * Math.sin(orbit.phi) * Math.sin(orbit.theta),
        orbit.lookY + orbit.radius * Math.cos(orbit.phi),
        orbit.radius * Math.sin(orbit.phi) * Math.cos(orbit.theta)
      );
      camera.lookAt(0, orbit.lookY, 0);

      updateOrganVisuals(elapsed);
      renderer.render(scene, camera);
    };
    animate();

    // Public bridge API for atlas.js (layer tabs, card hover, 3D severity heatmap)
    window.SahaAtlas3D = {
      setLayer(layer) {
        activeLayer = layer || 'all';
        if (activeLayer === 'nervous') {
          orbit.targetLookY = 1.25;
          orbit.targetRadius = 3.2;
        } else if (activeLayer === 'muscular') {
          orbit.targetLookY = -0.55;
          orbit.targetRadius = 3.8;
        } else {
          orbit.targetLookY = 0.10;
          orbit.targetRadius = 4.55;
        }
      },
      highlightOrgan(slug, on) {
        externalHighlightSlug = on ? slug : null;
        if (on && organEntries.has(slug)) {
          const entry = organEntries.get(slug);
          // Rotate gently toward back for kidneys, front for others
          if (slug === 'kidneys') {
            orbit.targetTheta = Math.PI;
          }
          orbit.targetLookY = Math.max(-0.9, Math.min(1.35, entry.basePos.y));
        }
      },
      setHeatmap(map) {
        heatmap = map && typeof map === 'object' ? { ...map } : {};
        const slugs = Object.keys(heatmap);
        if (slugs.length > 0 && organEntries.has(slugs[0])) {
          const first = organEntries.get(slugs[0]);
          orbit.targetLookY = Math.max(-0.9, Math.min(1.35, first.basePos.y));
          if (slugs[0] === 'kidneys') orbit.targetTheta = Math.PI;
          else orbit.targetTheta = 0.15;
        }
      },
    };
  }

  /* =========================================================================
   * MODE 2: Dedicated Single-Organ 3D Showcase (#organ3dStage on organ.php)
   * ========================================================================= */
  async function initSingleOrgan3D(container) {
    if (!hasWebGL()) {
      container.hidden = true;
      return;
    }
    const THREE = await loadThree();
    if (!THREE) {
      container.hidden = true;
      return;
    }

    const slug = container.dataset.organSlug || 'heart';
    const system = container.dataset.organSystem || 'vital';
    const canvasWrap = container.querySelector('.organ3d-canvas');
    if (!canvasWrap) return;

    const w = canvasWrap.clientWidth || 240;
    const h = canvasWrap.clientHeight || 200;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, w / h, 0.1, 20);
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(w, h);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    canvasWrap.innerHTML = '';
    canvasWrap.appendChild(renderer.domElement);

    scene.add(new THREE.AmbientLight(0xf6f1e7, 1.3));
    const key = new THREE.DirectionalLight(0xfffaf0, 1.7);
    key.position.set(2.5, 3.0, 3.5);
    scene.add(key);
    const rim = new THREE.DirectionalLight(0x6f9a5b, 1.0);
    rim.position.set(-2.5, -1.0, -2.5);
    scene.add(rim);

    const meshGroup = buildOrganMesh(THREE, slug, system);
    // Center & normalize scale for the close-up stage
    const box = new THREE.Box3().setFromObject(meshGroup);
    const center = box.getCenter(new THREE.Vector3());
    const size = box.getSize(new THREE.Vector3());
    const maxDim = Math.max(size.x, size.y, size.z) || 0.25;
    meshGroup.position.sub(center);

    const pivot = new THREE.Group();
    pivot.add(meshGroup);
    pivot.scale.setScalar(1.05 / maxDim);
    scene.add(pivot);

    const orbit = {
      theta: 0.4,
      phi: 1.45,
      radius: 2.6,
      targetTheta: 0.4,
      targetPhi: 1.45,
      targetRadius: 2.6,
      autoRotate: true,
    };
    attachOrbitControls(renderer.domElement, orbit, { minDist: 1.6, maxDist: 4.2 });

    const clock = new THREE.Clock();
    const animate = () => {
      requestAnimationFrame(animate);
      const dt = Math.min(clock.getDelta(), 0.05);
      const elapsed = clock.elapsedTime;
      if (orbit.autoRotate) orbit.targetTheta += dt * 0.55;

      orbit.theta += (orbit.targetTheta - orbit.theta) * 0.1;
      orbit.phi += (orbit.targetPhi - orbit.phi) * 0.1;
      orbit.radius += (orbit.targetRadius - orbit.radius) * 0.1;

      if (slug === 'heart') {
        const beat = 1 + Math.pow(Math.max(0, Math.sin(elapsed * 4.4)), 6) * 0.09;
        pivot.scale.setScalar((1.05 / maxDim) * beat);
      } else if (slug === 'lungs') {
        const breath = 1 + Math.sin(elapsed * 1.45) * 0.055;
        pivot.scale.setScalar((1.05 / maxDim) * breath);
      }

      camera.position.set(
        orbit.radius * Math.sin(orbit.phi) * Math.sin(orbit.theta),
        orbit.radius * Math.cos(orbit.phi),
        orbit.radius * Math.sin(orbit.phi) * Math.cos(orbit.theta)
      );
      camera.lookAt(0, 0, 0);
      renderer.render(scene, camera);
    };
    animate();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const fullStage = document.getElementById('atlas3dStage');
    if (fullStage) initFullAtlas3D(fullStage);

    const singleStage = document.getElementById('organ3dStage');
    if (singleStage) initSingleOrgan3D(singleStage);
  });
})();
