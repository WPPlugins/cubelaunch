// --- START OF FILE cubelaunch-webgl.js (CORE VERSION) ---
/*! CubeLaunch – ©2025 DigiBrief – GPL-2.0-or-later */
const CL_DEBUG = !!window.CL_DEBUG;
const dLog  = (...a) => CL_DEBUG && console.log('[CubeLaunch]', ...a);
const dWarn = (...a) => CL_DEBUG && console.warn('[CubeLaunch]', ...a);
const dErr  = (...a) => console.error('[CubeLaunch]', ...a);

// Import necessary functions
import { initBuffers } from "./init-buffers.js";
import { drawScene } from "./draw-scene.js";
// gl-matrix functions (like mat4) are globally available if gl-matrix script is loaded first

// --- Global Helper Functions  ---

function hexToRgb(hex) {
  hex = hex.replace(/^#/, '');
  if (![3,6].includes(hex.length)) { return { r:0, g:0, b:0 }; }
  let bigint = parseInt(hex, 16);
  let r, g, b;
  if (hex.length === 6) {
      r = (bigint >> 16) & 255;
      g = (bigint >> 8) & 255;
      b = (bigint & 255);
  } else if (hex.length === 3) {
      r = ((bigint >> 8) & 15) * 17;
      g = ((bigint >> 4) & 15) * 17;
      b = (bigint & 15) * 17;
  }
  return { r: r / 255, g: g / 255, b: b / 255 };
}

/** @private */
function isPowerOf2(value) {
    return (value & (value - 1)) === 0;
}

function resizeCanvasToDisplaySize(canvas) {
     const realToCSSPixels = window.devicePixelRatio || 1;
     const displayWidth = Math.floor(canvas.clientWidth * realToCSSPixels);
     const displayHeight = Math.floor(canvas.clientHeight * realToCSSPixels);
     if (displayWidth > 0 && displayHeight > 0 && (canvas.width !== displayWidth || canvas.height !== displayHeight)) {
         canvas.width = displayWidth;
         canvas.height = displayHeight;
         return true;
     }
     return false;
}

function initShaderProgram(gl, vsSource, fsSource) {
     const vertexShader = loadShader(gl, gl.VERTEX_SHADER, vsSource);
     const fragmentShader = loadShader(gl, gl.FRAGMENT_SHADER, fsSource);
      if (!vertexShader || !fragmentShader) {
        dErr("Shader compilation failed, cannot create program.");
           return null;
      }
     const shaderProgram = gl.createProgram();
     gl.attachShader(shaderProgram, vertexShader);
     gl.attachShader(shaderProgram, fragmentShader);
     gl.linkProgram(shaderProgram);
     if (!gl.getProgramParameter(shaderProgram, gl.LINK_STATUS)) {
         return null;
     }
     return shaderProgram;
}

function loadShader(gl, type, source) {
    const shader = gl.createShader(type);
    gl.shaderSource(shader, source);
    gl.compileShader(shader);

    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
    const shaderType = type === gl.VERTEX_SHADER ? 'VERTEX' : 'FRAGMENT';
    const errorInfo = gl.getShaderInfoLog(shader);
    dErr(`An error occurred compiling the ${shaderType} shader: ${errorInfo}`);

    /* translators: 1: Shader type (VERTEX/FRAGMENT), 2: error info */
    const DEFAULT_SHADER_ERROR = "An error occurred compiling the %1$s shader: %2$s";
    let errorMessage =
        (typeof CubeLaunchGlobalData !== 'undefined' && CubeLaunchGlobalData.i18n && typeof CubeLaunchGlobalData.i18n.webglShaderError === 'string')
            ? CubeLaunchGlobalData.i18n.webglShaderError
            : DEFAULT_SHADER_ERROR;
    errorMessage = errorMessage.replace('%1$s', shaderType).replace('%2$s', errorInfo);

        alert(errorMessage);

        gl.deleteShader(shader);
        return null;
    }
    return shader;
}

function loadTexture(gl, url) {
    return new Promise((resolve, reject) => {
        const texture = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, texture);
        const pixel = new Uint8Array([255, 255, 255, 255]);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, pixel);

        const image = new Image();
        image.crossOrigin = "anonymous";
        image.onload = () => {
            gl.bindTexture(gl.TEXTURE_2D, texture);
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, image);
            if (isPowerOf2(image.width) && isPowerOf2(image.height)) {
                gl.generateMipmap(gl.TEXTURE_2D);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
            } else {
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
            }
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
            resolve(texture);
        };
        image.onerror = () => {
            dErr("Failed to load texture: " + url);
            reject(new Error("Failed to load texture: " + url));
        };
        if (url && typeof url === 'string' && url.trim() !== '') { image.src = url; }
        else {
              dWarn("Invalid URL provided to loadTexture, rejecting.");
              reject(new Error("Invalid URL for texture: " + url));
         }
    });
}

function getDistance(touch1, touch2) {
    const dx = touch2.clientX - touch1.clientX;
    const dy = touch2.clientY - touch1.clientY;
    return Math.sqrt(dx * dx + dy * dy);
}

function getAngle(touch1, touch2) {
    const dx = touch2.clientX - touch1.clientX;
    const dy = touch2.clientY - touch1.clientY;
    return Math.atan2(dy, dx) * (180 / Math.PI);
}

// --- End Global Helper Functions ---

// --- Instance Management ---
const initializedInstances = new Set();

function initializeCubeLaunchInstance(instanceId, instanceData) {
    if (!instanceData || initializedInstances.has(instanceId)) {
        return;
    }

    const canvasId = instanceData.canvasId;
    const originalConfig = instanceData.config;
    const overrides = instanceData.configOverride || {};

    const canvas = document.getElementById(canvasId);
    const container = document.getElementById(instanceId);

    if ( !canvas || !originalConfig ) { return; }

    initializedInstances.add(instanceId);

    // Instance-Specific Variables
    let gl;
    let buffers;
    let textures = [];
    let cubeRotationMatrix = mat4.create();
    let cubeAngularVelocity = { x: 0.1, y: 0.1, z: 0 };
    let cubeScale = 1.0;
    let isDragging = false;
    let isPinching = false;
    let lastMousePosition = { x: 0, y: 0 };
    let initialPinchDistance = 0;
    let initialPinchAngle = 0;
    let tapStartTime = 0;
    let isTap = true;
    const tapThreshold = 200;
    const moveThreshold = 10;

    // ---[ WHEEL-ZOOM PATCH: make min/max scale 'let' (for desktop wheel zoom) ]---
    let minScale = 0.8;
    let maxScale = 1.2;
    // ----------------------------------------

    const rotationSpeed = 0.1;
    const friction = 0.997;
    let programInfo;
    let animationFrameId = null;
    let lastRenderTime = 0;

    // ---[ WHEEL-ZOOM PATCH: desktop zoom settings and helpers ]---
    // Desktop wheel-zoom settings
    const mqDesktop = window.matchMedia('(min-width: 601px)');
    const hasFinePointer = window.matchMedia('(pointer:fine)').matches;

    // Inner zone: only wheel-zoom when cursor is inside the central 60%
    // (0.2 margin per edge). Tweak to taste.
    const INNER_ZONE_MARGIN = 0.20;

    // Slightly larger default on desktop so the cube fills more of the canvas
    const DESKTOP_DEFAULT_SCALE = 1.05;
    // Allow zoom-in on desktop
    const DESKTOP_MAX_SCALE = 1.2;

    if (hasFinePointer && mqDesktop.matches) {
      cubeScale = Math.min(DESKTOP_MAX_SCALE, Math.max(minScale, DESKTOP_DEFAULT_SCALE));
      maxScale  = DESKTOP_MAX_SCALE;
    }

    // Utility: is mouse inside the inner zone?
    function insideInnerZone(evt, el) {
      const r = el.getBoundingClientRect();
      const x = (evt.clientX - r.left) / r.width;
      const y = (evt.clientY - r.top)  / r.height;
      return (
        x >= INNER_ZONE_MARGIN &&
        x <= 1 - INNER_ZONE_MARGIN &&
        y >= INNER_ZONE_MARGIN &&
        y <= 1 - INNER_ZONE_MARGIN
      );
    }
    // ----------------------------------------

    // Config Data
    const shape = originalConfig.selectedShape || 'cube';

    // --- Shape-specific visual scale shim (temporary until geometry normalization) ---
    const SHAPE_SCALES = { cube: 1.0, pyramid: 1.05 }; // tweak 1.15 -> taste
    const shapeScale = SHAPE_SCALES[shape] || 1.0;

    const faceMedia = Array.isArray(originalConfig.faceMedia) ? originalConfig.faceMedia : [];
    const defaultTextureUrl = instanceData.defaultTextureUrl || '';
    const originalBgColorHex = originalConfig.backgroundColor || '#000000';

    // Determine Final Config Values
    const finalBgColorHex = overrides.backgroundColor || originalBgColorHex;
    const finalBgColor = hexToRgb(finalBgColorHex);

    // Initialize WebGL Context
    try {
		gl = canvas.getContext( 'webgl2', { antialias: true, preserveDrawingBuffer: false } )
		  || canvas.getContext( 'webgl',  { antialias: true, preserveDrawingBuffer: false } )
		  || canvas.getContext( 'experimental-webgl', { antialias: true, preserveDrawingBuffer: false } );

		if ( !gl ) { throw new Error( 'WebGL context creation failed (webgl2/webgl/webgl-experimental).' ); }

	} catch ( error ) {

		/* translators: %s = error message returned by the browser */
        const DEFAULT_WEBGL_ERROR = "Unable to initialize WebGL. Your browser or machine may not support it. Error: %s";
        let errorMsg =
            (typeof CubeLaunchGlobalData !== "undefined" && CubeLaunchGlobalData.i18n && typeof CubeLaunchGlobalData.i18n.webglInitError === "string")
                ? CubeLaunchGlobalData.i18n.webglInitError
                : DEFAULT_WEBGL_ERROR;
        errorMsg = errorMsg.replace("%s", error.message);

		if ( container ) {
			container.innerHTML =
				'<p role="alert" style="color:red;text-align:center;">' + errorMsg + '</p>';
		} else {
			alert( errorMsg );             
		}

		initializedInstances.delete( instanceId );
		return;
	}

    // --- Shaders (Main Rendering Shaders Only) ---
    const vsSource = `
    attribute vec4 aVertexPosition;
    attribute vec3 aVertexNormal;
    attribute vec2 aTextureCoord;

    uniform mat4 uNormalMatrix;
    uniform mat4 uModelViewMatrix;
    uniform mat4 uProjectionMatrix;

    varying highp vec2 vTextureCoord;
    varying highp vec3 vLighting;

    void main(void) {
      gl_Position = uProjectionMatrix * uModelViewMatrix * aVertexPosition;
      vTextureCoord = aTextureCoord;

      highp vec3 ambientLight = vec3(0.35, 0.35, 0.35);
      highp vec3 directionalLightColor = vec3(1, 1, 1);
      highp vec3 directionalVector = normalize(vec3(0.85, 0.8, 0.75));

      highp vec4 transformedNormal = uNormalMatrix * vec4(aVertexNormal, 1.0);
      highp float directional = max(dot(transformedNormal.xyz, directionalVector), 0.0);
      vLighting = ambientLight + (directionalLightColor * directional);
    }
    `;

    const fsSource = `
    varying highp vec2 vTextureCoord;
    varying highp vec3 vLighting;

    uniform sampler2D uSampler;

    void main(void) {
        highp vec4 texel = texture2D(uSampler, vTextureCoord);
        /* Composite over white to avoid black-matte bleed from straight/lossy alpha */
        highp vec3 overWhite = mix(vec3(1.0, 1.0, 1.0), texel.rgb, texel.a);
        gl_FragColor = vec4(overWhite * vLighting, 1.0);
    }
    `;

    // Initialize main shader program
    const shaderProgram = initShaderProgram(gl, vsSource, fsSource);
    if (!shaderProgram) { initializedInstances.delete(instanceId); return; }

    programInfo = {
        program: shaderProgram,
        attribLocations: {
            vertexPosition: gl.getAttribLocation(shaderProgram, "aVertexPosition"),
            vertexNormal: gl.getAttribLocation(shaderProgram, "aVertexNormal"),
            textureCoord: gl.getAttribLocation(shaderProgram, "aTextureCoord"),
        },
        uniformLocations: {
            projectionMatrix: gl.getUniformLocation(shaderProgram, "uProjectionMatrix"),
            modelViewMatrix: gl.getUniformLocation(shaderProgram, "uModelViewMatrix"),
            normalMatrix: gl.getUniformLocation(shaderProgram, "uNormalMatrix"),
            uSampler: gl.getUniformLocation(shaderProgram, "uSampler"),
        },
    };

    // --- Buffers ---
    buffers = initBuffers(gl, shape);
    if (!buffers) {
         initializedInstances.delete(instanceId);
         return;
    }

    // --- Textures ---
    function loadAllInstanceTextures() {
        textures = new Array(faceMedia.length);
        const promises = faceMedia.map((media, index) => {
            let urlToLoad = media.url;
            if (!urlToLoad) {
                urlToLoad = defaultTextureUrl;
            }
            return loadTexture(gl, urlToLoad)
                .then(texture => { textures[index] = texture; })
                .catch(error => {
                    const placeholder = gl.createTexture();
                    gl.bindTexture(gl.TEXTURE_2D, placeholder);
                    const pixel = new Uint8Array([200, 200, 200, 255]);
                    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, pixel);
                    textures[index] = placeholder;
                });
        });
        return Promise.allSettled(promises).then(() => {});
    }

    loadAllInstanceTextures()
        .then(() => {
            startRenderLoop();
        })
        .catch(error => {
            startRenderLoop();
        });

    // --- Event Handlers (Core) ---

    /** Returns true for the primary mouse button *or* for events
    that don’t have .button at all (touch / synthetic objects). */
    function isPrimaryPointer(evt) {
        return (evt.button === undefined || evt.button === 0);
    }
    function handleMouseDown(event) {
        if (!isPrimaryPointer(event)) { return; }  // ← ignore right / middle buttons
        isDragging = true;
        isPinching = false;
        isTap = true;
        lastMousePosition = { x: event.clientX, y: event.clientY };
        tapStartTime = Date.now();
        canvas.style.cursor = 'grabbing';
    }

    function handleMouseMove(event) {
        if (!isPrimaryPointer(event)) { return; }
        const currentX = event.clientX;
        const currentY = event.clientY;
        if (isTap && (Math.abs(currentX - lastMousePosition.x) > moveThreshold || Math.abs(currentY - lastMousePosition.y) > moveThreshold)) {
            isTap = false;
        }
        if (isDragging) {
            const deltaX = currentX - lastMousePosition.x;
            const deltaY = currentY - lastMousePosition.y;
            cubeAngularVelocity.y = deltaX * rotationSpeed;
            cubeAngularVelocity.x = deltaY * rotationSpeed;
            lastMousePosition = { x: currentX, y: currentY };
        }
    }

    function handleMouseUp(event) {
        if (!isPrimaryPointer(event)) { return; }
        isDragging = false;
        isPinching = false;
        canvas.style.cursor = 'grab';
    }

    function handleMouseLeave(event) {
        if (!isPrimaryPointer(event)) { return; }
        if (isDragging) {
            isDragging = false;
            isPinching = false;
            canvas.style.cursor = 'grab';
        }
    }

    function handleTouchStart(event) {
        event.preventDefault();
        if (event.touches.length === 1) {
            handleMouseDown(event.touches[0]);
        } else if (event.touches.length === 2) {
            isDragging = false;
            isPinching = true;
            isTap = false;
            initialPinchDistance = getDistance(event.touches[0], event.touches[1]);
            initialPinchAngle = getAngle(event.touches[0], event.touches[1]);
        }
    }

    function handleTouchMove(event) {
        event.preventDefault();
         if (isDragging && event.touches.length === 1) {
             handleMouseMove(event.touches[0]);
         } else if (isPinching && event.touches.length === 2) {
             const touch1 = event.touches[0];
             const touch2 = event.touches[1];
             const currentPinchDistance = getDistance(touch1, touch2);
             const currentPinchAngle = getAngle(touch1, touch2);

             const zoomFactor = currentPinchDistance / initialPinchDistance;
             cubeScale *= zoomFactor;
             cubeScale = Math.max(minScale, Math.min(maxScale, cubeScale));
             initialPinchDistance = currentPinchDistance;

             let angleDiff = currentPinchAngle - initialPinchAngle;
            if (angleDiff > 180)  angleDiff -= 360;
            if (angleDiff < -180) angleDiff += 360;
            const angleRad = angleDiff * Math.PI / 180;

            const rotationMatrix = mat4.create();
            mat4.rotateZ(rotationMatrix, rotationMatrix, -angleRad); // minus sign is "intuitive" direction
            mat4.multiply(cubeRotationMatrix, rotationMatrix, cubeRotationMatrix);
            initialPinchAngle = currentPinchAngle;
        }
    }

    function handleTouchEnd(event) {
        event.preventDefault();
        if (event.changedTouches.length > 0) {
             handleMouseUp(event.changedTouches[0]);
        }
        if (event.touches.length < 2) { isPinching = false; }
        if (event.touches.length < 1) {
             isDragging = false;
             canvas.style.cursor = 'grab';
        } else if (event.touches.length === 1) {
             isDragging = true;
             isPinching = false;
             isTap = false;
             lastMousePosition = { x: event.touches[0].clientX, y: event.touches[0].clientY };
             canvas.style.cursor = 'grabbing';
        }
    }

    // ---[ WHEEL-ZOOM PATCH: desktop wheel-zoom handler ]---
    function handleWheel(event) {
      // Desktop only (fine pointer) and above the mobile breakpoint
      if (!hasFinePointer || !mqDesktop.matches) return;

      // Only zoom when the cursor is in the inner zone; otherwise let the page scroll
      if (!insideInnerZone(event, canvas)) return;

      // We’re taking over the wheel; prevent page scroll
      event.preventDefault();

      // Trackpad-friendly zoom curve: use an exponential factor
      // Negative deltaY = zoom in, positive = zoom out
      const zoom = Math.exp(-event.deltaY * 0.0012);
      cubeScale = Math.max(minScale, Math.min(maxScale, cubeScale * zoom));
    }
    // ----------------------------------------

    // --- Add Listeners to this specific canvas ---
    canvas.addEventListener('mousedown', handleMouseDown, false);
    canvas.addEventListener('mousemove', handleMouseMove, false);
    canvas.addEventListener('mouseup', handleMouseUp, false);
    canvas.addEventListener('mouseleave', handleMouseLeave, false);
    canvas.addEventListener('touchstart', handleTouchStart, { passive: false });
    canvas.addEventListener('touchmove', handleTouchMove, { passive: false });
    canvas.addEventListener('touchend', handleTouchEnd, { passive: false });
    canvas.addEventListener('touchcancel', handleTouchEnd, { passive: false });
    canvas.style.cursor = 'grab';

    // ---[ WHEEL-ZOOM PATCH: register the wheel handler (non-passive so we can preventDefault) ]---
    canvas.addEventListener('wheel', handleWheel, { passive: false });
    // ----------------------------------------

 // --- Resize handling (debounced/event-driven) ---
let needResize = true; // force one resize the first frame
let _ro;
if ('ResizeObserver' in window) {
  _ro = new ResizeObserver(() => { needResize = true; });
  _ro.observe(canvas);
} else {
  // Fallback if ResizeObserver not supported
  window.addEventListener('resize', () => { needResize = true; }, { passive: true });
}   

    // --- Render Loop (Core) ---
    function renderInstance(now) {
        if (!gl || gl.isContextLost()) {
            if (animationFrameId) cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
            return;
         }

        now *= 0.001;
        let deltaTime = now - lastRenderTime;
        lastRenderTime = now;
        if (deltaTime < 0.0001) { deltaTime = 0.016; }
        deltaTime = Math.min(deltaTime, 0.1);

        let deltaRotation = { x: cubeAngularVelocity.x * deltaTime, y: cubeAngularVelocity.y * deltaTime };
        let rotationMatrix = mat4.create();
        mat4.rotateX(rotationMatrix, rotationMatrix, deltaRotation.x);
        mat4.rotateY(rotationMatrix, rotationMatrix, deltaRotation.y);
        mat4.multiply(cubeRotationMatrix, rotationMatrix, cubeRotationMatrix);

        cubeAngularVelocity.x *= friction;
        cubeAngularVelocity.y *= friction;
        cubeAngularVelocity.z *= friction;

        // Snap tiny velocities to zero to avoid micro-jitter
if (Math.abs(cubeAngularVelocity.x) < 0.0001) cubeAngularVelocity.x = 0;
if (Math.abs(cubeAngularVelocity.y) < 0.0001) cubeAngularVelocity.y = 0;
if (Math.abs(cubeAngularVelocity.z) < 0.0001) cubeAngularVelocity.z = 0;

        if (needResize) {
            if (resizeCanvasToDisplaySize(canvas)) {
                gl.viewport(0, 0, gl.canvas.width, gl.canvas.height);
            }
            needResize = false;
        }

        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        drawScene(gl, programInfo, buffers, textures, cubeRotationMatrix, cubeScale * shapeScale, finalBgColor, shape);

        animationFrameId = requestAnimationFrame(renderInstance);
    }

    function startRenderLoop() {
         if (!animationFrameId) {
              lastRenderTime = performance.now() * 0.001;
              animationFrameId = requestAnimationFrame(renderInstance);
         }
    }

}

// --- Global Initialization Runner (DOMContentLoaded for Coming Soon) ---
document.addEventListener('DOMContentLoaded', () => {

    if (typeof window.cubelaunchData !== 'undefined' && window.cubelaunchData.context === 'coming_soon') {
        const mainCanvas = document.getElementById('glcanvas'); 
        if (mainCanvas) {
            const mainInstanceId = 'cubelaunch-instance-coming-soon';
            const mainCanvasId = mainInstanceId + '-canvas'; 
            mainCanvas.id = mainCanvasId;

            let container = mainCanvas.closest('#cubelaunch-container') || mainCanvas.parentElement;
            if (container) {
                container.id = mainInstanceId;
            }

            const mainInstanceData = {
                canvasId: mainCanvasId, 
                config: window.cubelaunchData.config,
                configOverride: window.cubelaunchData.configOverride,
                
                defaultTextureUrl: window.cubelaunchData.defaultTextureUrl || (window.CubeLaunchGlobalData && window.CubeLaunchGlobalData.defaultTextureUrl),
                context: window.cubelaunchData.context
            };

            if (typeof window.CubeLaunchWebGL === 'object' && typeof window.CubeLaunchWebGL.initInstance === 'function') {
                window.CubeLaunchWebGL.initInstance(mainInstanceId, mainInstanceData);
            } else if (typeof initializeCubeLaunchInstance === 'function') {
                 initializeCubeLaunchInstance(mainInstanceId, mainInstanceData);
            }
        }
    }
});

// --- Process Delayed Inits (from shortcodes/blocks) ---

if (window.cubelaunchDelayedInit && Array.isArray(window.cubelaunchDelayedInit) && window.cubelaunchDelayedInit.length > 0) {
    window.cubelaunchDelayedInit.slice().forEach(item => {
        if (typeof window.CubeLaunchWebGL === 'object' && typeof window.CubeLaunchWebGL.initInstance === 'function') {
            window.CubeLaunchWebGL.initInstance(item.id, item.data);
        } else if (typeof initializeCubeLaunchInstance === 'function') {
            initializeCubeLaunchInstance(item.id, item.data);
        }
    });
    window.cubelaunchDelayedInit = []; 
}

// --- Expose the main initialization function to the global namespace ---
window.CubeLaunchWebGL = window.CubeLaunchWebGL || {}; 
if (typeof window.CubeLaunchWebGL.initInstance === 'undefined') {
    window.CubeLaunchWebGL.initInstance = initializeCubeLaunchInstance; 
}

// --- End of File cubelaunch-webgl.js (CORE VERSION) ---
