(() => {
    if (window.ScanFeedback) return;
    let context;
    function unlock() {
        try {
            const Audio = window.AudioContext || window.webkitAudioContext;
            if (!Audio) return;
            context ||= new Audio();
            if (context.state === 'suspended') context.resume().catch(() => {});
        } catch (_) {}
    }
    function play(state) {
        unlock();
        if (!context) return;
        const start = context.currentTime;
        const success = state === 'success';
        [0, ...(success ? [0.11] : [])].forEach((offset, index) => {
            const tone = context.createOscillator(), volume = context.createGain();
            tone.type = 'sine'; tone.frequency.value = success ? (index ? 1320 : 990) : 220;
            volume.gain.setValueAtTime(0, start + offset);
            volume.gain.linearRampToValueAtTime(0.22, start + offset + 0.008);
            volume.gain.exponentialRampToValueAtTime(0.001, start + offset + (success ? 0.1 : 0.25));
            tone.connect(volume); volume.connect(context.destination);
            tone.start(start + offset); tone.stop(start + offset + (success ? 0.12 : 0.27));
        });
    }
    document.addEventListener('pointerdown', unlock, {capture: true});
    document.addEventListener('keydown', unlock, {capture: true});
    document.addEventListener('click', event => {
        if (event.target.closest('[data-test-scan-sound]')) play('success');
    });
    window.ScanFeedback = {play};
})();
