<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache');

function getUptime(): array {
    $uptime_seconds = (float) file_get_contents('/proc/uptime');
    $days    = (int)($uptime_seconds / 86400);
    $hours   = (int)(($uptime_seconds % 86400) / 3600);
    $minutes = (int)(($uptime_seconds % 3600) / 60);
    return [
        'seconds' => (int)$uptime_seconds,
        'human'   => sprintf('%dd %dh %dm', $days, $hours, $minutes),
        'days'    => $days,
        'hours'   => $hours,
        'minutes' => $minutes,
    ];
}

function getLoadAvg(): array {
    $line = file_get_contents('/proc/loadavg');
    $parts = explode(' ', trim($line));
    return [
        '1min'  => (float)$parts[0],
        '5min'  => (float)$parts[1],
        '15min' => (float)$parts[2],
        'procs' => $parts[3] ?? '',
    ];
}

function getMemInfo(): array {
    $content = file_get_contents('/proc/meminfo');
    $info = [];
    foreach (explode("\n", $content) as $line) {
        if (preg_match('/^(\w+):\s+(\d+)\s+kB/', $line, $m)) {
            $info[$m[1]] = (int)$m[2];
        }
    }
    $total     = $info['MemTotal']     ?? 0;
    $free      = $info['MemFree']      ?? 0;
    $buffers   = $info['Buffers']      ?? 0;
    $cached    = $info['Cached']       ?? 0;
    $sreclaimable = $info['SReclaimable'] ?? 0;
    $available = $info['MemAvailable'] ?? ($free + $buffers + $cached);
    $used      = $total - $available;

    $swap_total = $info['SwapTotal'] ?? 0;
    $swap_free  = $info['SwapFree']  ?? 0;
    $swap_used  = $swap_total - $swap_free;

    return [
        'total_kb'      => $total,
        'used_kb'       => $used,
        'free_kb'       => $free,
        'available_kb'  => $available,
        'buffers_kb'    => $buffers,
        'cached_kb'     => $cached,
        'total_mb'      => round($total / 1024, 1),
        'used_mb'       => round($used / 1024, 1),
        'available_mb'  => round($available / 1024, 1),
        'percent'       => $total > 0 ? round($used / $total * 100, 1) : 0,
        'swap_total_mb' => round($swap_total / 1024, 1),
        'swap_used_mb'  => round($swap_used / 1024, 1),
        'swap_percent'  => $swap_total > 0 ? round($swap_used / $swap_total * 100, 1) : 0,
    ];
}

function getDiskInfo(): array {
    $disks = [];
    $output = shell_exec("df -BM --output=target,size,used,avail,pcent -x tmpfs -x devtmpfs -x squashfs 2>/dev/null");
    if (!$output) {
        $output = shell_exec("df -BM 2>/dev/null");
    }
    $lines = array_filter(explode("\n", trim($output)));
    $header = true;
    foreach ($lines as $line) {
        if ($header) { $header = false; continue; }
        $parts = preg_split('/\s+/', trim($line));
        if (count($parts) < 5) continue;
        $mount   = $parts[0];
        $size    = (int)str_replace('M', '', $parts[1]);
        $used    = (int)str_replace('M', '', $parts[2]);
        $avail   = (int)str_replace('M', '', $parts[3]);
        $percent = (int)str_replace('%', '', $parts[4]);
        // Skip small or virtual filesystems
        if ($size < 100) continue;
        $disks[] = [
            'mount'    => $mount,
            'size_mb'  => $size,
            'used_mb'  => $used,
            'avail_mb' => $avail,
            'percent'  => $percent,
            'size_gb'  => round($size / 1024, 1),
            'used_gb'  => round($used / 1024, 1),
            'avail_gb' => round($avail / 1024, 1),
        ];
    }
    return $disks;
}

function getCpuTemp(): ?float {
    // Try hwmon sensors
    $paths = glob('/sys/class/hwmon/hwmon*/temp*_input');
    foreach ((array)$paths as $path) {
        $val = @file_get_contents($path);
        if ($val !== false) {
            $temp = (float)$val / 1000.0;
            if ($temp > 0 && $temp < 120) return round($temp, 1);
        }
    }
    // Try thermal_zone
    $zones = glob('/sys/class/thermal/thermal_zone*/temp');
    foreach ((array)$zones as $zone) {
        $val = @file_get_contents($zone);
        if ($val !== false) {
            $temp = (float)$val / 1000.0;
            if ($temp > 0 && $temp < 120) return round($temp, 1);
        }
    }
    // Try sensors command
    $sensors = shell_exec('sensors 2>/dev/null | grep -i "core 0" | head -1');
    if ($sensors && preg_match('/\+([\d.]+)°C/', $sensors, $m)) {
        return (float)$m[1];
    }
    return null;
}

function getCpuInfo(): array {
    $ncores = (int)shell_exec('nproc 2>/dev/null') ?: 1;
    $model  = '';
    $content = @file_get_contents('/proc/cpuinfo');
    if ($content && preg_match('/model name\s*:\s*(.+)/i', $content, $m)) {
        $model = trim($m[1]);
    }
    return [
        'cores' => $ncores,
        'model' => $model,
    ];
}

function getHostname(): string {
    return trim(shell_exec('hostname 2>/dev/null') ?: 'unknown');
}

// Build response
$data = [
    'timestamp' => date('Y-m-d H:i:s'),
    'hostname'  => getHostname(),
    'uptime'    => getUptime(),
    'load'      => getLoadAvg(),
    'memory'    => getMemInfo(),
    'disks'     => getDiskInfo(),
    'cpu'       => getCpuInfo(),
    'cpu_temp'  => getCpuTemp(),
];

echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
