// draw-scene.js CORE VERSION (No Picking/Clicking Logic)
/*! CubeLaunch – ©2025 DigiBrief – GPL-2.0-or-later
* Portions were adapted from https://github.com/mdn/dom-examples CC0-1.0
*/

// Ensure that mat4 is available globally if you're not using ES modules.
// If you decide to use ES modules, uncomment the import statement below.
// import { mat4 } from "gl-matrix"; // Ensure you have this import at the top

/**
 * Draws the scene with the given parameters.
 * CORE VERSION: Renders the shape with textures and lighting, but without face-picking detection.
 *
 * @param {WebGLRenderingContext} gl - The WebGL context.
 * @param {Object} programInfo - The shader program information.
 * @param {Object} buffers - The buffers containing vertex data.
 * @param {Array<WebGLTexture>} textures - Array of textures for each face.
 * @param {mat4} cubeRotationMatrix - The rotation matrix of the shape.
 * @param {number} cubeScale - The scale factor of the shape.
 * @param {Object} backgroundColor - The background color in RGB.
 * @param {string} shape - The shape to render ('cube' or 'pyramid').
 */

function drawScene(gl, programInfo, buffers, textures, cubeRotationMatrix, cubeScale, backgroundColor, shape) {
  // Use backgroundColor to set clear color
  gl.clearColor(backgroundColor.r, backgroundColor.g, backgroundColor.b, 1.0);
  gl.clearDepth(1.0); // Clear everything
  gl.enable(gl.DEPTH_TEST); // Enable depth testing
  gl.depthFunc(gl.LEQUAL); // Near things obscure far things

  // Clear the canvas before we start drawing on it.
  gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);

  // Adjust fieldOfView based on cubeScale
  const baseFieldOfView = (60 * Math.PI) / 180; // in radians
  const fieldOfView = baseFieldOfView / cubeScale; // Adjust FOV inversely with scale

  // Create a perspective matrix
  const aspect = gl.canvas.width / gl.canvas.height;
  const zNear = 0.1;
  const zFar = 100.0;
  const projectionMatrix = mat4.create();

  mat4.perspective(projectionMatrix, fieldOfView, aspect, zNear, zFar);

  // Initialize modelViewMatrix
  const modelViewMatrix = mat4.create();

  // Adjust camera distance based on cubeScale
  const baseCameraDistance = -4.8; // Base camera distance
  const adjustedCameraDistance = baseCameraDistance - (cubeScale - 1.0) * 2.0; // Adjust multiplier as needed
  mat4.translate(modelViewMatrix, modelViewMatrix, [0.0, 0.0, adjustedCameraDistance]);

  // Apply rotation
  mat4.multiply(modelViewMatrix, modelViewMatrix, cubeRotationMatrix);

  // Apply scaling
  mat4.scale(modelViewMatrix, modelViewMatrix, [cubeScale, cubeScale, cubeScale]);

  // Compute normalMatrix (needed for lighting calculations)
  const normalMatrix = mat4.create();
  mat4.invert(normalMatrix, modelViewMatrix);
  mat4.transpose(normalMatrix, normalMatrix);

  // Tell WebGL to use our program when drawing
  gl.useProgram(programInfo.program);

  // Set shader uniforms
  gl.uniformMatrix4fv(programInfo.uniformLocations.projectionMatrix, false, projectionMatrix);
  gl.uniformMatrix4fv(programInfo.uniformLocations.modelViewMatrix, false, modelViewMatrix);

  // Set normalMatrix (lighting uniform) - Removed the !picking check, as it's always the normal path now
  gl.uniformMatrix4fv(programInfo.uniformLocations.normalMatrix, false, normalMatrix);


  // Bind attribute buffers - Removed the if(picking)/else block, keeping the normal path
  setPositionAttribute(gl, buffers, programInfo);
  setTextureAttribute(gl, buffers, programInfo);
  setNormalAttribute(gl, buffers, programInfo); // Keep normal attribute for lighting

  // Bind the index buffer
  gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, buffers.indices);

  // Define face-specific variables based on the shape with offsets in bytes
  let faceCount, faceVertexCounts, faceOffsets;

  if (shape === 'pyramid') {
    faceCount = 5;
    faceVertexCounts = [6, 3, 3, 3, 3]; // Base (6 indices), Sides (3 indices each)
  } else { // Default to cube
    faceCount = 6;
    faceVertexCounts = [6, 6, 6, 6, 6, 6]; // Cube faces
  }

  // Calculate offsets in bytes
  faceOffsets = [];
  let offset = 0;
  for (let i = 0; i < faceCount; i++) {
    faceOffsets.push(offset);
    offset += faceVertexCounts[i] * 2; // Multiply by 2 because each index is 2 bytes (UNSIGNED_SHORT)
  }

  

  // Normal rendering with textures - Removed the 'else' wrapper, this is the only path now
  for (let i = 0; i < faceCount; i++) {
    // Bind the appropriate texture
    gl.activeTexture(gl.TEXTURE0);
    gl.bindTexture(gl.TEXTURE_2D, textures[i]);
    gl.uniform1i(programInfo.uniformLocations.uSampler, 0); // Tell shader to use texture unit 0

    // Draw the face
    const byteOffset = faceOffsets[i];
    const vertexCount = faceVertexCounts[i];
    gl.drawElements(gl.TRIANGLES, vertexCount, gl.UNSIGNED_SHORT, byteOffset);
  }
}

/**
 * Binds and enables the position attribute.
 *
 * @param {WebGLRenderingContext} gl - The WebGL context.
 * @param {Object} buffers - The buffers containing vertex data.
 * @param {Object} programInfo - The shader program information.
 */
function setPositionAttribute(gl, buffers, programInfo) {
  const numComponents = 3; // x, y, z
  const type = gl.FLOAT; // 32-bit floats
  const normalize = false;
  const stride = 0;
  const offset = 0;
  gl.bindBuffer(gl.ARRAY_BUFFER, buffers.position);
  gl.vertexAttribPointer(
    programInfo.attribLocations.vertexPosition,
    numComponents,
    type,
    normalize,
    stride,
    offset
  );
  gl.enableVertexAttribArray(programInfo.attribLocations.vertexPosition);
}

/**
 * Binds and enables the texture coordinate attribute.
 *
 * @param {WebGLRenderingContext} gl - The WebGL context.
 * @param {Object} buffers - The buffers containing vertex data.
 * @param {Object} programInfo - The shader program information.
 */
function setTextureAttribute(gl, buffers, programInfo) {
  const numComponents = 2; // u, v
  const type = gl.FLOAT; // 32-bit floats
  const normalize = false;
  const stride = 0;
  const offset = 0;
  gl.bindBuffer(gl.ARRAY_BUFFER, buffers.textureCoord);
  gl.vertexAttribPointer(
    programInfo.attribLocations.textureCoord,
    numComponents,
    type,
    normalize,
    stride,
    offset
  );
  gl.enableVertexAttribArray(programInfo.attribLocations.textureCoord);
}

/**
 * Binds and enables the normal attribute (Used for Lighting).
 *
 * @param {WebGLRenderingContext} gl - The WebGL context.
 * @param {Object} buffers - The buffers containing vertex data.
 * @param {Object} programInfo - The shader program information.
 */
// Kept setNormalAttribute function as lighting is preserved
function setNormalAttribute(gl, buffers, programInfo) {
  const numComponents = 3; // x, y, z
  const type = gl.FLOAT; // 32-bit floats
  const normalize = false;
  const stride = 0;
  const offset = 0;
  gl.bindBuffer(gl.ARRAY_BUFFER, buffers.normal);
  gl.vertexAttribPointer(
    programInfo.attribLocations.vertexNormal,
    numComponents,
    type,
    normalize,
    stride,
    offset
  );
  gl.enableVertexAttribArray(programInfo.attribLocations.vertexNormal);
}

export { drawScene };



