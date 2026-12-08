using System.Runtime.InteropServices;

namespace Chase.Etl;

internal sealed record ImportPlan(string Target, string Fingerprint, RestorePlan[] Backups, int WorkerCapacity)
{
    public int StepCount => Backups.Length + AccountingSource.All.Length + 2
        + JobCatalog.Phases.Sum(phase => phase.Sum(group => group.Length));

    public static int Capacity(int targetConnections, int legacyConnections) =>
        Math.Min(Math.Min(targetConnections, legacyConnections), Math.Min(Environment.ProcessorCount, AvailableWorkerMemory()));

    private static int AvailableWorkerMemory()
    {
        var memory = new MemoryStatus { Length = (uint)Marshal.SizeOf<MemoryStatus>() };
        if (!GlobalMemoryStatusEx(ref memory)) return 1;
        // Include the lookup dictionaries and bulk-load buffers held by each job.
        const ulong bytesPerWorker = 768UL * 1024UL * 1024UL;
        return (int)Math.Max(1UL, memory.AvailablePhysical / bytesPerWorker);
    }

    [StructLayout(LayoutKind.Sequential)]
    private struct MemoryStatus
    {
        public uint Length;
        public uint MemoryLoad;
        public ulong TotalPhysical;
        public ulong AvailablePhysical;
        public ulong TotalPageFile;
        public ulong AvailablePageFile;
        public ulong TotalVirtual;
        public ulong AvailableVirtual;
        public ulong AvailableExtendedVirtual;
    }

    [DllImport("kernel32.dll")]
    [return: MarshalAs(UnmanagedType.Bool)]
    private static extern bool GlobalMemoryStatusEx(ref MemoryStatus status);
}
