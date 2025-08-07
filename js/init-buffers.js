// init-buffers.js CORE VERSION
/*! CubeLaunch – ©2025 DigiBrief – GPL-2.0-or-later
* Portions were adapted from https://github.com/mdn/dom-examples CC0-1.0
*/
// CORE VERSION - No Rotation Logic

function initBuffers(gl, shape = []) {
  if (shape === 'pyramid') {
    // Initialize buffers for the pyramid
    const positionBuffer = initPyramidPositionBuffer(gl);
    const indexBuffer = initPyramidIndexBuffer(gl);
    const normalBuffer = initPyramidNormalBuffer(gl);
    const textureCoordBuffer = initPyramidTextureBuffer(gl);

    return {
      position: positionBuffer,
      normal: normalBuffer,
      textureCoord: textureCoordBuffer,
      indices: indexBuffer,
    };
  } else {
    // Default to cube if shape is not 'pyramid'
    const positionBuffer = initCubePositionBuffer(gl);
    const indexBuffer = initCubeIndexBuffer(gl);
    const normalBuffer = initCubeNormalBuffer(gl);
    const textureCoordBuffer = initCubeTextureBuffer(gl);

    return {
      position: positionBuffer,
      normal: normalBuffer,
      textureCoord: textureCoordBuffer,
      indices: indexBuffer,
    };
  }
}

function initCubePositionBuffer(gl) {
  const positionBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, positionBuffer);

  const positions = [
    // Front face
    -1.0, -1.0,  1.0, // v0
     1.0, -1.0,  1.0, // v1
     1.0,  1.0,  1.0, // v2
    -1.0,  1.0,  1.0, // v3
    // Back face
    -1.0, -1.0, -1.0, // v4
    -1.0,  1.0, -1.0, // v5
     1.0,  1.0, -1.0, // v6
     1.0, -1.0, -1.0, // v7
    // Top face
    -1.0,  1.0, -1.0, // v8
    -1.0,  1.0,  1.0, // v9
     1.0,  1.0,  1.0, // v10
     1.0,  1.0, -1.0, // v11
    // Bottom face
    -1.0, -1.0, -1.0, // v12
     1.0, -1.0, -1.0, // v13
     1.0, -1.0,  1.0, // v14
    -1.0, -1.0,  1.0, // v15
    // Right face
     1.0, -1.0, -1.0, // v16
     1.0,  1.0, -1.0, // v17
     1.0,  1.0,  1.0, // v18
     1.0, -1.0,  1.0, // v19
    // Left face
    -1.0, -1.0, -1.0, // v20
    -1.0, -1.0,  1.0, // v21
    -1.0,  1.0,  1.0, // v22
    -1.0,  1.0, -1.0, // v23
  ];

  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(positions), gl.STATIC_DRAW);

  return positionBuffer;
}

function initCubeTextureBuffer(gl) { 
  const textureCoordBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, textureCoordBuffer);

  const canonicalTextureCoordinates = [
    // Front face (+Z) 1
    0.0, 1.0, // v0 (Bottom-Left)
    1.0, 1.0, // v1 (Bottom-Right)
    1.0, 0.0, // v2 (Top-Right)
    0.0, 0.0, // v3 (Top-Left)

    // Back face (−Z) 2 - Rotated 180 Degrees to not reverse any text
    1.0, 0.0, // v4 (Bottom-Left)
    0.0, 0.0, // v5 (Bottom-Right)
    0.0, 1.0, // v6 (Top-Right)
    1.0, 1.0, // v7 (Top-Left)

    // Top face (+Y) 3
    0.0, 1.0, // v8 (Bottom-Left)
    1.0, 1.0, // v9 (Bottom-Right)
    1.0, 0.0, // v10 (Top-Right)
    0.0, 0.0, // v11 (Top-Left)

    // Bottom face (−Y) 4 - Rotated 180 Degrees to not reverse any text
    1.0, 0.0, // v12 (Bottom-Left)
    0.0, 0.0, // v13 (Bottom-Right)
    0.0, 1.0, // v14 (Top-Right)
    1.0, 1.0, // v15 (Top-Left)

    // Right face (+X) 5
    0.0, 1.0, // v16 (Bottom-Left)
    1.0, 1.0, // v17 (Bottom-Right)
    1.0, 0.0, // v18 (Top-Right)
    0.0, 0.0, // v19 (Top-Left)

    // Left face (−X) 6 - Rotated 180 Degrees to not reverse any text
    1.0, 0.0, // v20 (Bottom-Left)
    0.0, 0.0, // v21 (Bottom-Right)
    0.0, 1.0, // v22 (Top-Right)
    1.0, 1.0, // v23 (Top-Left)
  ];



  // Use the final potentially rotated coordinates
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(canonicalTextureCoordinates), gl.STATIC_DRAW);

  return textureCoordBuffer;
}


// currently initColorBuffer not used 
// function initColorBuffer(gl) {
//   const faceColors = [
//     [1.0, 1.0, 1.0, 1.0], // Front face: white
//     [1.0, 0.0, 0.0, 1.0], // Back face: red
//     [0.0, 1.0, 0.0, 1.0], // Top face: green
//     [0.0, 0.0, 1.0, 1.0], // Bottom face: blue
//     [1.0, 1.0, 0.0, 1.0], // Right face: yellow
//     [1.0, 0.0, 1.0, 1.0], // Left face: purple
//   ];

  // Convert the array of colors into a table for all the vertices.

//   var colors = [];

//   for (var j = 0; j < faceColors.length; ++j) {
//     const c = faceColors[j];
    // Repeat each color four times for the four vertices of the face
//     colors = colors.concat(c, c, c, c);
//   }

//   const colorBuffer = gl.createBuffer();
//   gl.bindBuffer(gl.ARRAY_BUFFER, colorBuffer);
//   gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(colors), gl.STATIC_DRAW);

//   return colorBuffer;
// }

function initCubeIndexBuffer(gl) {
  const indexBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, indexBuffer);

  const indices = [
    // Front face
     0,  1,  2,     0,  2,  3,
    // Back face
     4,  5,  6,     4,  6,  7,
    // Top face
     8,  9, 10,     8, 10, 11,
    // Bottom face
    12, 13, 14,    12, 14, 15,
    // Right face
    16, 17, 18,    16, 18, 19,
    // Left face
    20, 21, 22,    20, 22, 23,
  ];

  gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(indices), gl.STATIC_DRAW);

  return indexBuffer;
}

function initCubeNormalBuffer(gl) {
  const normalBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, normalBuffer);

  const vertexNormals = [
    // Front face
     0.0,  0.0,  1.0, // v0
     0.0,  0.0,  1.0, // v1
     0.0,  0.0,  1.0, // v2
     0.0,  0.0,  1.0, // v3
    // Back face
     0.0,  0.0, -1.0, // v4
     0.0,  0.0, -1.0, // v5
     0.0,  0.0, -1.0, // v6
     0.0,  0.0, -1.0, // v7
    // Top face
     0.0,  1.0,  0.0, // v8
     0.0,  1.0,  0.0, // v9
     0.0,  1.0,  0.0, // v10
     0.0,  1.0,  0.0, // v11
    // Bottom face
     0.0, -1.0,  0.0, // v12
     0.0, -1.0,  0.0, // v13
     0.0, -1.0,  0.0, // v14
     0.0, -1.0,  0.0, // v15
    // Right face
     1.0,  0.0,  0.0, // v16
     1.0,  0.0,  0.0, // v17
     1.0,  0.0,  0.0, // v18
     1.0,  0.0,  0.0, // v19
    // Left face
    -1.0,  0.0,  0.0, // v20
    -1.0,  0.0,  0.0, // v21
    -1.0,  0.0,  0.0, // v22
    -1.0,  0.0,  0.0, // v23
  ];

  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(vertexNormals), gl.STATIC_DRAW);

  return normalBuffer;
}

function initPyramidPositionBuffer(gl) {
  const positionBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, positionBuffer);

  const positions = [
    // Base face (two triangles)
    -1.0, -0.5, -1.0, // v0
     1.0, -0.5, -1.0, // v1
     1.0, -0.5,  1.0, // v2

    -1.0, -0.5, -1.0, // v3
     1.0, -0.5,  1.0, // v4
    -1.0, -0.5,  1.0, // v5

    // Side 1
    -1.0, -0.5, -1.0, // v6
     1.0, -0.5, -1.0, // v7
     0.0,  1.5,  0.0, // v8

    // Side 2
     1.0, -0.5, -1.0, // v9
     1.0, -0.5,  1.0, // v10
     0.0,  1.5,  0.0, // v11

    // Side 3
     1.0, -0.5,  1.0, // v12
    -1.0, -0.5,  1.0, // v13
     0.0,  1.5,  0.0, // v14

    // Side 4
    -1.0, -0.5,  1.0, // v15
    -1.0, -0.5, -1.0, // v16
     0.0,  1.5,  0.0, // v17
  ];

  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(positions), gl.STATIC_DRAW);

  return positionBuffer;
}

// CORE VERSION - Uses canonical coordinates directly
function initPyramidTextureBuffer(gl) {
  const textureCoordBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, textureCoordBuffer);

// Canonical (original) UVs
  const canonicalTextureCoordinates = [
    // Base face (two triangles) - Flip u coordinates
    1.0, 0.0, // v0 (was 0.0, 0.0)
    0.0, 0.0, // v1 (was 1.0, 0.0)
    0.0, 1.0, // v2 (was 1.0, 1.0)

    1.0, 0.0, // v3 (was 0.0, 0.0)
    0.0, 1.0, // v4 (was 1.0, 1.0)
    1.0, 1.0, // v5 (was 0.0, 1.0)

    // Side 1 (already flipped horizontally)
    1.0, 1.0, // v6 (bottom left)
    0.0, 1.0, // v7 (bottom right)
    0.5, 0.0, // v8 (top center)

    // Side 2 (already flipped horizontally)
    1.0, 1.0, // v9
    0.0, 1.0, // v10
    0.5, 0.0, // v11

    // Side 3 (already flipped horizontally)
    1.0, 1.0, // v12
    0.0, 1.0, // v13
    0.5, 0.0, // v14

    // Side 4 (already flipped horizontally)
    1.0, 1.0, // v15
    0.0, 1.0, // v16
    0.5, 0.0, // v17
  ];



   gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(canonicalTextureCoordinates), gl.STATIC_DRAW); // Use canonical array

  return textureCoordBuffer;
}

function initPyramidIndexBuffer(gl) {
  const indexBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, indexBuffer);

  const indices = [
    // Base face (two triangles) - Adjusted winding order
    0, 1, 2,
    3, 4, 5,

    // Side 1
    6, 7, 8,

    // Side 2
    9, 10, 11,

    // Side 3
    12, 13, 14,

    // Side 4
    15, 16, 17,
  ];

  gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(indices), gl.STATIC_DRAW);

  return indexBuffer;
}

function initPyramidNormalBuffer(gl) {
  const normalBuffer = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, normalBuffer);

  const positions = [
    // Same positions as in initPyramidPositionBuffer
    // Base face (two triangles)
    -1.0, -0.5, -1.0, // v0
     1.0, -0.5, -1.0, // v1
     1.0, -0.5,  1.0, // v2

    -1.0, -0.5, -1.0, // v3
     1.0, -0.5,  1.0, // v4
    -1.0, -0.5,  1.0, // v5

    // Side 1
    -1.0, -0.5, -1.0, // v6
     1.0, -0.5, -1.0, // v7
     0.0,  1.5,  0.0, // v8

    // Side 2
     1.0, -0.5, -1.0, // v9
     1.0, -0.5,  1.0, // v10
     0.0,  1.5,  0.0, // v11

    // Side 3
     1.0, -0.5,  1.0, // v12
    -1.0, -0.5,  1.0, // v13
     0.0,  1.5,  0.0, // v14

    // Side 4
    -1.0, -0.5,  1.0, // v15
    -1.0, -0.5, -1.0, // v16
     0.0,  1.5,  0.0, // v17
  ];

  const indices = [
    // Same indices as in initPyramidIndexBuffer
    // Base face (two triangles)
    0, 1, 2,
    3, 4, 5,

    // Side 1
    6, 7, 8,

    // Side 2
    9, 10, 11,

    // Side 3
   12, 13, 14,

    // Side 4
   15, 16, 17,
  ];

  const normals = [];

  for (let i = 0; i < indices.length; i += 3) {
    const ia = indices[i] * 3;
    const ib = indices[i + 1] * 3;
    const ic = indices[i + 2] * 3;

    const ax = positions[ia];
    const ay = positions[ia + 1];
    const az = positions[ia + 2];

    const bx = positions[ib];
    const by = positions[ib + 1];
    const bz = positions[ib + 2];

    const cx = positions[ic];
    const cy = positions[ic + 1];
    const cz = positions[ic + 2];

    // Compute vectors
    const AB = [bx - ax, by - ay, bz - az];
    const AC = [cx - ax, cy - ay, cz - az];

    // Compute normal via cross product
    const normal = [
      AB[1] * AC[2] - AB[2] * AC[1],
      AB[2] * AC[0] - AB[0] * AC[2],
      AB[0] * AC[1] - AB[1] * AC[0],
    ];

    // Normalize the normal
    const length = Math.hypot(normal[0], normal[1], normal[2]);
    normal[0] /= length;
    normal[1] /= length;
    normal[2] /= length;

     // Determine if this face is a side face
    let faceIndex = i / 3;
    if (faceIndex >= 2) { // Side faces start after the first two triangles
      // Invert the normals for side faces
      normal[0] *= -1;
      normal[1] *= -1;
      normal[2] *= -1;
    }

    // Assign normal to each vertex of the face
    normals.push(...normal);
    normals.push(...normal);
    normals.push(...normal);
  }

  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(normals), gl.STATIC_DRAW);

  return normalBuffer;
}

export { initBuffers };