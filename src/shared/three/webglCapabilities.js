let cachedCapability = null;

export function getWebGLCapability() {
  if (cachedCapability) return cachedCapability;
  if (typeof window === 'undefined' || typeof document === 'undefined') {
    cachedCapability = { available: false, isSoftwareGl: true };
    return cachedCapability;
  }

  try {
    const canvas = document.createElement('canvas');
    const gl = canvas.getContext('webgl2') || canvas.getContext('webgl');
    if (!gl) {
      cachedCapability = { available: false, isSoftwareGl: true };
      return cachedCapability;
    }
    const ext = gl.getExtension('WEBGL_debug_renderer_info');
    const param = ext ? ext.UNMASKED_RENDERER_WEBGL : gl.RENDERER;
    const gpu = String(gl.getParameter(param) || '');
    gl.getExtension('WEBGL_lose_context')?.loseContext();
    const isSoftwareGl = /SwiftShader|llvmpipe|softpipe|Software|Basic Render/i.test(gpu);
    cachedCapability = { available: true, isSoftwareGl };
    return cachedCapability;
  } catch {
    cachedCapability = { available: false, isSoftwareGl: true };
    return cachedCapability;
  }
}

export function scheduleAfterDraw(renderer, callback) {
  const gl = renderer.getContext();
  if (!gl || typeof gl.fenceSync !== 'function') {
    return window.setTimeout(callback, 80);
  }
  const sync = gl.fenceSync(gl.SYNC_GPU_COMMANDS_COMPLETE, 0);
  gl.flush();
  let timerId;
  const poll = () => {
    const state = sync && gl.getSyncParameter(sync, gl.SYNC_STATUS);
    if (state === gl.UNSIGNALED) {
      timerId = window.setTimeout(poll, 5);
    } else {
      if (sync) gl.deleteSync(sync);
      timerId = window.setTimeout(callback, 80);
    }
  };
  timerId = window.setTimeout(poll, 5);
  return timerId;
}
