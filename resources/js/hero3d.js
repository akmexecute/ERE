/**
 * EthioProperty (ERE) — Luxury 3D Hero Villa Scene (Vanilla Three.js)
 * Procedural Architectural Residence with Parallax, Particles, and Hardware Performance Guards.
 */
import * as THREE from 'three';

export function initHero3d(containerId = 'hero-3d-canvas-container') {
    const container = document.getElementById(containerId);
    if (!container) return;

    // 1. Hardware & Preference Fallback Checks
    if (window.innerWidth < 768) return; // Skip 3D on mobile viewports for speed and zero CLS
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2) return;
    if (navigator.connection && (navigator.connection.saveData || /2g/.test(navigator.connection.effectiveType))) return;

    // Check WebGL availability
    try {
        const canvasTest = document.createElement('canvas');
        const gl = canvasTest.getContext('webgl') || canvasTest.getContext('experimental-webgl');
        if (!gl) return;
    } catch (e) {
        return;
    }

    // 2. Scene, Camera, and Renderer Setup
    const width = container.clientWidth || window.innerWidth;
    const height = container.clientHeight || 700;

    const scene = new THREE.Scene();
    scene.background = null; // Transparent canvas layered over dark backdrop
    scene.fog = new THREE.FogExp2(0x121212, 0.022);

    const camera = new THREE.PerspectiveCamera(42, width / height, 0.5, 120);
    const baseCameraPos = new THREE.Vector3(14, 6.5, 20);
    camera.position.copy(baseCameraPos);
    const lookTarget = new THREE.Vector3(1.5, 1.8, 0);
    camera.lookAt(lookTarget);

    const renderer = new THREE.WebGLRenderer({
        antialias: window.devicePixelRatio < 2,
        alpha: true,
        powerPreference: 'high-performance',
    });
    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;

    const canvas = renderer.domElement;
    canvas.style.position = 'absolute';
    canvas.style.top = '0';
    canvas.style.left = '0';
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    canvas.style.pointerEvents = 'none';
    canvas.style.opacity = '0';
    canvas.style.transition = 'opacity 0.4s ease-out';
    canvas.setAttribute('aria-hidden', 'true');
    container.appendChild(canvas);

    // 3. Lighting Setup
    const ambientLight = new THREE.AmbientLight(0x4A453B, 1.1);
    scene.add(ambientLight);

    const sunLight = new THREE.DirectionalLight(0xFFF5E4, 1.8);
    sunLight.position.set(18, 22, 12);
    scene.add(sunLight);

    const goldAccentLight = new THREE.SpotLight(0xC5A059, 2.4, 30, Math.PI / 4, 0.4);
    goldAccentLight.position.set(-4, 10, 8);
    goldAccentLight.target.position.set(1.5, 2, 0);
    scene.add(goldAccentLight);
    scene.add(goldAccentLight.target);

    // 4. Procedural Modern Architectural Villa
    const villaGroup = new THREE.Group();

    // Ground Plane with subtle grid
    const groundGeo = new THREE.PlaneGeometry(80, 80);
    const groundMat = new THREE.MeshStandardMaterial({
        color: 0x141618,
        roughness: 0.85,
        metalness: 0.1,
    });
    const ground = new THREE.Mesh(groundGeo, groundMat);
    ground.rotation.x = -Math.PI / 2;
    ground.position.y = -0.01;
    villaGroup.add(ground);

    // Lower Volume: 10 x 3 x 6 in Sand / Warm Off-White
    const lowerGeo = new THREE.BoxGeometry(10, 3, 6);
    const lowerMat = new THREE.MeshStandardMaterial({
        color: 0xE5DEC9,
        roughness: 0.5,
        metalness: 0.05,
    });
    const lowerMesh = new THREE.Mesh(lowerGeo, lowerMat);
    lowerMesh.position.set(0, 1.5, 0);
    villaGroup.add(lowerMesh);

    // Upper Cantilevered Volume: 11.5 x 2.8 x 5.2 in #F1ECE0, shifted +2.5 on x
    const upperGeo = new THREE.BoxGeometry(11.5, 2.8, 5.2);
    const upperMat = new THREE.MeshStandardMaterial({
        color: 0xF1ECE0,
        roughness: 0.4,
        metalness: 0.08,
    });
    const upperMesh = new THREE.Mesh(upperGeo, upperMat);
    upperMesh.position.set(2.5, 4.2, 0.3);
    villaGroup.add(upperMesh);

    // Thin Dark Roof Slab
    const roofGeo = new THREE.BoxGeometry(12.2, 0.22, 5.8);
    const roofMat = new THREE.MeshStandardMaterial({
        color: 0x22262B,
        roughness: 0.7,
        metalness: 0.2,
    });
    const roofMesh = new THREE.Mesh(roofGeo, roofMat);
    roofMesh.position.set(2.5, 5.68, 0.3);
    villaGroup.add(roofMesh);

    // Glass Facade Panels
    const glassMat = new THREE.MeshStandardMaterial({
        color: 0xC2D7E0,
        roughness: 0.08,
        metalness: 0.9,
        transparent: true,
        opacity: 0.38,
    });

    const lowerGlassGeo = new THREE.BoxGeometry(6.5, 2.7, 0.1);
    const lowerGlass = new THREE.Mesh(lowerGlassGeo, glassMat);
    lowerGlass.position.set(-1.2, 1.5, 3.02);
    villaGroup.add(lowerGlass);

    const upperGlassGeo = new THREE.BoxGeometry(8.5, 2.5, 0.1);
    const upperGlass = new THREE.Mesh(upperGlassGeo, glassMat);
    upperGlass.position.set(3.2, 4.2, 2.92);
    villaGroup.add(upperGlass);

    // Warm Interior Glow
    const interiorLight = new THREE.PointLight(0xFFA630, 2.2, 16);
    interiorLight.position.set(1.5, 2.5, 1.2);
    villaGroup.add(interiorLight);

    // Timber Vertical Screen Slats (#8A5A33)
    const timberMat = new THREE.MeshStandardMaterial({
        color: 0x8A5A33,
        roughness: 0.65,
    });
    for (let s = 0; s < 7; s++) {
        const slatGeo = new THREE.BoxGeometry(0.12, 2.6, 0.2);
        const slat = new THREE.Mesh(slatGeo, timberMat);
        slat.position.set(-3.5 + s * 0.45, 4.2, 2.95);
        villaGroup.add(slat);
    }

    // Front Infinity Pool (#2B6F86)
    const poolGeo = new THREE.BoxGeometry(8.5, 0.15, 3.8);
    const poolMat = new THREE.MeshStandardMaterial({
        color: 0x2B6F86,
        roughness: 0.15,
        metalness: 0.65,
    });
    const pool = new THREE.Mesh(poolGeo, poolMat);
    pool.position.set(0.5, 0.08, 5.5);
    villaGroup.add(pool);

    // 4 Minimalist Trees
    const trunkMat = new THREE.MeshStandardMaterial({ color: 0x362C28, roughness: 0.8 });
    const foliageMat = new THREE.MeshStandardMaterial({ color: 0x2D4336, roughness: 0.7 });
    const treePositions = [
        [-6.5, 4.5],
        [-7.5, -2.5],
        [9.2, 4.2],
        [9.8, -1.8],
    ];

    treePositions.forEach(([tx, tz]) => {
        const trunkGeo = new THREE.CylinderGeometry(0.12, 0.15, 3.2, 6);
        const trunk = new THREE.Mesh(trunkGeo, trunkMat);
        trunk.position.set(tx, 1.6, tz);
        villaGroup.add(trunk);

        const foliageGeo = new THREE.ConeGeometry(1.2, 3.0, 7);
        const foliage = new THREE.Mesh(foliageGeo, foliageMat);
        foliage.position.set(tx, 3.6, tz);
        villaGroup.add(foliage);
    });

    scene.add(villaGroup);

    // 5. Gold Ambient Floating Dust Particles (~260 particles)
    const particleCount = 260;
    const particleGeo = new THREE.BufferGeometry();
    const particlePositions = new Float32Array(particleCount * 3);
    const particleSpeeds = new Float32Array(particleCount);

    for (let i = 0; i < particleCount; i++) {
        particlePositions[i * 3] = (Math.random() - 0.5) * 32;
        particlePositions[i * 3 + 1] = Math.random() * 12 + 0.2;
        particlePositions[i * 3 + 2] = (Math.random() - 0.5) * 26;
        particleSpeeds[i] = 0.003 + Math.random() * 0.005;
    }

    particleGeo.setAttribute('position', new THREE.BufferAttribute(particlePositions, 3));

    const particleMat = new THREE.PointsMaterial({
        color: 0xC5A059,
        size: 0.14,
        transparent: true,
        opacity: 0.65,
        blending: THREE.AdditiveBlending,
    });

    const particles = new THREE.Points(particleGeo, particleMat);
    scene.add(particles);

    // 6. Interactive Parallax & Scroll Easing
    let mouseX = 0;
    let mouseY = 0;
    let targetCameraX = baseCameraPos.x;
    let targetCameraY = baseCameraPos.y;
    let scrollYOffset = 0;

    const handleMouseMove = (e) => {
        const normX = (e.clientX / window.innerWidth) * 2 - 1;
        const normY = -(e.clientY / window.innerHeight) * 2 + 1;
        mouseX = normX * 1.8;
        mouseY = normY * 1.2;
    };

    const handleScroll = () => {
        scrollYOffset = window.scrollY * 0.004;
    };

    window.addEventListener('mousemove', handleMouseMove, { passive: true });
    window.addEventListener('scroll', handleScroll, { passive: true });

    // 7. FPS Performance Guard & Intersection Observer
    let lastTime = performance.now();
    let frameCount = 0;
    let lowFpsSeconds = 0;
    let isPaused = false;

    const observer = new IntersectionObserver(([entry]) => {
        isPaused = !entry.isIntersecting;
    }, { threshold: 0.1 });
    observer.observe(container);

    // 8. Animation Render Loop
    let initialFrameRendered = false;

    function animate(currentTime) {
        requestAnimationFrame(animate);

        if (isPaused) return;

        // FPS Monitoring
        frameCount++;
        if (currentTime - lastTime >= 1000) {
            const currentFps = frameCount;
            frameCount = 0;
            lastTime = currentTime;

            if (currentFps < 30) {
                lowFpsSeconds++;
                if (lowFpsSeconds >= 3) {
                    // Performance downgrade: lower pixel ratio and disable shadows
                    renderer.setPixelRatio(1);
                    particleMat.size = 0.08;
                }
            } else {
                lowFpsSeconds = 0;
            }
        }

        // Camera Parallax Lerp
        targetCameraX = baseCameraPos.x + mouseX;
        targetCameraY = baseCameraPos.y + mouseY + scrollYOffset;

        camera.position.x += (targetCameraX - camera.position.x) * 0.04;
        camera.position.y += (targetCameraY - camera.position.y) * 0.04;
        camera.lookAt(lookTarget);

        // Slow Subtle Villa Rotation Parallax
        villaGroup.rotation.y = mouseX * 0.03;

        // Particle Drift
        const positions = particleGeo.attributes.position.array;
        for (let i = 0; i < particleCount; i++) {
            positions[i * 3 + 1] += particleSpeeds[i];
            if (positions[i * 3 + 1] > 12) {
                positions[i * 3 + 1] = 0.2;
            }
        }
        particleGeo.attributes.position.needsUpdate = true;

        renderer.render(scene, camera);

        // First frame fade-in with 0 CLS
        if (!initialFrameRendered) {
            initialFrameRendered = true;
            canvas.style.opacity = '1';
        }
    }

    requestAnimationFrame(animate);

    // 9. Resize Handling
    const handleResize = () => {
        const newW = container.clientWidth || window.innerWidth;
        const newH = container.clientHeight || 700;
        camera.aspect = newW / newH;
        camera.updateProjectionMatrix();
        renderer.setSize(newW, newH);
    };

    window.addEventListener('resize', handleResize, { passive: true });
}

// Auto-initialize if DOM is ready and container exists
if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initHero3d());
    } else {
        initHero3d();
    }
}

