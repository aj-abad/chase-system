interface UseMisscanSirenOptions {
  volume?: number;
  cycles?: number;
  sweepSeconds?: number;
  /** High tone in Hz (default: 880) */
  highHz?: number;
  /** Low tone in Hz (default: 440) */
  lowHz?: number;
}

export function useMisscanSiren(options: UseMisscanSirenOptions = {}) {
  const { volume = 1, cycles = 5, sweepSeconds = 0.125, highHz = 880, lowHz = 440 } = options;

  let ctx: AudioContext | null = null;
  // Shared across scan pages; every new development page load starts quiet.
  const muted = useState<boolean>("dev-scan-siren-muted", () => import.meta.dev);
  const activeOscillators = new Set<OscillatorNode>();

  if (import.meta.dev) {
    watch(muted, (value) => {
      if (!value) return;
      for (const osc of activeOscillators) {
        try { osc.stop(); } catch { /* already stopped */ }
      }
      activeOscillators.clear();
    });
  }

  function unlock() {
    if (import.meta.dev && muted.value) return;
    if (!ctx) ctx = new AudioContext();
    if (ctx.state === "suspended") return ctx.resume();
  }

  // Unlock during the scanner/keyboard gesture, before the async API response.
  onMounted(() => {
    document.addEventListener("pointerdown", unlockFromGesture);
    document.addEventListener("keydown", unlockFromGesture);
  });
  function unlockFromGesture() {
    try { void unlock()?.catch(() => {}); } catch { /* device has no audio */ }
  }

  async function play() {
    if (import.meta.dev && muted.value) return;
    try {
      await unlock();
      if (import.meta.dev && muted.value) return;
      if (!ctx || ctx.state !== "running") return;

      const osc = ctx.createOscillator();
      activeOscillators.add(osc);
      osc.onended = () => activeOscillators.delete(osc);
      const gain = ctx.createGain();
      osc.type = "square"; // harsh = loud
      osc.connect(gain);
      gain.connect(ctx.destination);

      const now = ctx.currentTime;
      // Odd number of sweeps so we start high and end low.
      const totalSweeps = cycles * 2 - 1;
      const duration = sweepSeconds * totalSweeps;

      osc.frequency.setValueAtTime(highHz, now);
      for (let i = 0; i < totalSweeps; i++) {
        // Even sweep → down to low, odd sweep → back up to high. Last sweep is even → ends low.
        const target = i % 2 === 0 ? lowHz : highHz;
        osc.frequency.linearRampToValueAtTime(target, now + (i + 1) * sweepSeconds);
      }

      gain.gain.setValueAtTime(0.0001, now);
      gain.gain.exponentialRampToValueAtTime(volume, now + 0.03);
      gain.gain.setValueAtTime(volume, now + duration - 0.05);
      gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

      osc.start(now);
      osc.stop(now + duration);
    } catch {
      // audio not critical — ignore
    }
  }

  onScopeDispose(() => {
    document.removeEventListener("pointerdown", unlockFromGesture);
    document.removeEventListener("keydown", unlockFromGesture);
    void ctx?.close();
    ctx = null;
  });

  return { play, muted };
}
