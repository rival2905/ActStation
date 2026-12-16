// Build-time adjustment for @mediapipe/tasks-vision 1.4.0 (Apache-2.0).
// The SDK initializes an optional diagnostics sender even with modelAssetBuffer.
// Omit its initialization and timer entirely. CSP independently blocks remote connections.
export function localVision() {
    const initialize = 'var r=t.h.Aa();t.m=new Th(t.D(),e,r)';
    return {
        name: 'studio-local-vision',
        enforce: 'pre',
        transform(source, id) {
            if (!id.replaceAll('\\', '/').endsWith('/@mediapipe/tasks-vision/vision_bundle.mjs')) return;
            if (source.split(initialize).length !== 2) {
                this.error('Review local-only MediaPipe settings after the SDK update.');
            }
            return { code: source.replace(initialize, ''), map: null };
        },
    };
}
