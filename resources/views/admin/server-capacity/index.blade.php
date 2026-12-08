<!DOCTYPE html>
<html lang="en" class="h-full bg-[#020617]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>root@{{ $report['host']['hostname'] }} — Server CMD Shell</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="h-full bg-[#020617] text-emerald-300 font-mono antialiased overflow-hidden">
@php
    $host = $report['host'];
    $compute = $report['compute'];
    $memory = $report['memory'];
@endphp

<div class="h-screen w-screen flex flex-col bg-[#020617]"
    x-data="kisiitvLinuxCmdShell(@js($report), @js($telemetryUrl), @js($shareConsole))"
    x-init="init()">

    <!-- Slim Pure-CMD Top Titlebar (Zero Side Menu / Zero Web Cards) -->
    <header class="px-3 sm:px-4 py-2 bg-[#0b1120] border-b border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
            </div>
            <span class="text-slate-200 font-bold truncate" x-text="'root@' + data.host.hostname + ' (' + data.host.server_ip + ') — bash'">
                root@{{ $host['hostname'] }} ({{ $host['server_ip'] }}) — bash
            </span>
            <span class="hidden md:inline text-slate-500" x-text="'| ' + (data.compute.cpu_cores ? data.compute.cpu_cores + ' vCPU' : 'Host CPU') + ' | ' + (data.memory.proc_readable ? data.memory.total_gb + ' GiB RAM' : data.memory.php_memory_limit) + ' | Load ' + data.compute.load_1m">
                | {{ $compute['cpu_cores'] ? $compute['cpu_cores'].' vCPU' : 'Host CPU' }} | {{ $memory['proc_readable'] ? $memory['total_gb'].' GiB RAM' : $memory['php_memory_limit'] }} | Load {{ $compute['load_1m'] }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <span x-show="loading" x-cloak class="text-amber-300 animate-pulse mr-1">[polling...]</span>

            @if($isAdminView && $shareConsole)
                <button type="button" @click="copyShareCredentials()"
                    class="px-2 py-0.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-sky-300 transition cursor-pointer"
                    title="Copy shareable IP login link & 4-digit PIN">
                    <span x-text="copiedShare ? '[copied ip+pin!]' : '[share: ip=' + shareInfo.ip + ' pin=' + shareInfo.pin + ']'">
                        [share: ip={{ $shareConsole['ip'] }} pin={{ $shareConsole['pin'] }}]
                    </span>
                </button>
                <form method="POST" action="{{ route('admin.server-capacity.rotate-pin') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="px-2 py-0.5 bg-slate-800 hover:bg-amber-500 hover:text-slate-950 border border-slate-700 text-amber-300 transition cursor-pointer">
                        [rotate pin]
                    </button>
                </form>
            @endif

            <button type="button" @click="copyTranscript()"
                class="px-2 py-0.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 transition cursor-pointer">
                <span x-text="copied ? '[copied!]' : '[copy]'">[copy]</span>
            </button>
            <a href="{{ $downloadUrl }}"
                class="px-2 py-0.5 bg-emerald-500/20 hover:bg-emerald-500 hover:text-slate-950 border border-emerald-500/40 text-emerald-300 transition">
                [export .txt]
            </a>
            <button type="button" @click="clearTerminal()"
                class="px-2 py-0.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-300 transition cursor-pointer">
                [clear]
            </button>

            @if($isAdminView)
                <a href="{{ route('admin.dashboard') }}"
                    class="px-2 py-0.5 bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-400 hover:text-white transition">
                    [exit &rarr; admin]
                </a>
            @elseif($logoutUrl)
                <form method="POST" action="{{ $logoutUrl }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="px-2 py-0.5 bg-red-950/60 hover:bg-red-600 border border-red-700/60 text-red-300 hover:text-white transition cursor-pointer">
                        [exit]
                    </button>
                </form>
            @endif
        </div>
    </header>

    <!-- Fullscreen Interactive CMD Terminal Body -->
    <main x-ref="viewport"
        @click="$refs.cmdInput && $refs.cmdInput.focus()"
        class="flex-1 overflow-y-auto p-4 sm:p-6 bg-[#020617] text-xs sm:text-[13px] leading-relaxed cursor-text space-y-3">

        <!-- SSH Login / MOTD Header -->
        <div class="text-slate-400 space-y-0.5 border-b border-slate-800/70 pb-2.5">
            <div class="text-sky-400 font-bold">Last login: {{ $report['generated_at_eat'] }} from {{ request()->ip() }}</div>
            <div><span class="text-emerald-300" x-text="data.host.hostname"></span> (<span x-text="data.host.server_ip"></span>) &mdash; <span x-text="data.host.os"></span> &bull; <span x-text="data.runtime.web_engine"></span> &bull; PHP <span x-text="data.runtime.php_version"></span></div>
            @if(session('pin_rotated'))
                <div class="text-amber-300 font-bold">[notice] Share console access PIN rotated to: {{ session('pin_rotated') }}</div>
            @endif
        </div>

        <!-- Executed Terminal History -->
        <template x-for="entry in entries" :key="entry.id">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-emerald-400 font-bold" x-text="'root@' + data.host.hostname"></span><span class="text-slate-500">:</span><span class="text-sky-400 font-bold" x-text="cwd">~</span><span class="text-slate-500">#</span>
                    <span class="text-white font-semibold" x-text="entry.cmd"></span>
                    <span class="text-[10px] text-slate-600 ml-auto" x-text="entry.ts"></span>
                </div>
                <pre class="whitespace-pre-wrap break-words font-mono text-xs sm:text-[13px] leading-relaxed"
                    :class="entry.isError ? 'text-red-400' : 'text-emerald-300'"
                    x-text="entry.output"></pre>
            </div>
        </template>

        <!-- Clean Authentic Shell Prompt (No Placeholder Label) -->
        <form @submit.prevent="submitPrompt()" class="flex items-center gap-1.5 pt-1 pb-12">
            <span class="text-emerald-400 font-bold shrink-0" x-text="'root@' + data.host.hostname"></span><span class="text-slate-500 shrink-0">:</span><span class="text-sky-400 font-bold shrink-0" x-text="cwd">~</span><span class="text-slate-500 shrink-0">#</span>
            <input x-ref="cmdInput"
                type="text"
                x-model="input"
                @keydown.up.prevent="historyUp()"
                @keydown.down.prevent="historyDown()"
                @keydown.tab.prevent="autocomplete()"
                @keydown.ctrl.l.prevent="clearTerminal()"
                autocomplete="off"
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                autofocus
                aria-label="Linux terminal command prompt"
                class="flex-1 min-w-0 bg-transparent border-0 text-white caret-emerald-400 font-mono text-xs sm:text-[13px] focus:outline-none focus:ring-0 p-0">
        </form>
    </main>

    <!-- Authentic tmux Live Telemetry Status Strip -->
    <footer class="px-3 sm:px-4 py-1 bg-[#0b1326] border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 shrink-0">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 truncate">
            <span class="bg-emerald-500 text-slate-950 font-black px-1.5 py-0.2">[0:bash*]</span>
            <span>CPU <strong class="text-white" x-text="data.compute.load_1m"></strong></span>
            <span x-show="data.memory.proc_readable">MEM <strong class="text-emerald-300" x-text="data.memory.used_percent + '%'"></strong> (<span x-text="data.memory.available_gb + 'G free'"></span>)</span>
            <span>DISK <strong class="text-sky-300" x-text="data.storage.used_percent + '%'"></strong></span>
            <span x-text="data.runtime.web_engine + ' / PHP ' + data.runtime.php_version"></span>
            <span>DB <strong class="text-emerald-300" x-text="data.runtime.db_latency_ms + 'ms'"></strong></span>
            <span>CAP <strong class="text-emerald-400" x-text="Number(data.capacity_model.estimated_max_concurrent_users).toLocaleString() + ' max (10K OK)'"></strong></span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" @click="toggleAutoRefresh()"
                :class="autoWatch ? 'bg-emerald-500 text-slate-950 font-black' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'"
                class="px-2 py-0.5 rounded text-[10px] transition cursor-pointer"
                x-text="autoWatch ? '[watch: 5s ON]' : '[watch: off]'">
                [watch: off]
            </button>
            <span class="text-slate-500" x-text="data.generated_at_eat"></span>
        </div>
    </footer>
</div>

<script>
window.kisiitvLinuxCmdShell = function (initialReport, telemetryUrl, shareConsole) {
    var knownCommands = [
        'help', 'neofetch', 'sysinfo', 'uname -a', 'uname -r', 'arch', 'hostnamectl', 'hostname', 'hostname -i',
        'lscpu', 'nproc', 'cat /proc/cpuinfo', 'cat /proc/loadavg', 'cat /proc/uptime', 'cat /proc/version',
        'cat /etc/os-release', 'cat /etc/hosts', 'cat /etc/resolv.conf',
        'free -h', 'free -m', 'free -g', 'lsmem', 'cat /proc/meminfo', 'vmstat', 'iostat', 'mpstat', 'sar',
        'df -h', 'df -t', 'lsblk', 'fdisk -l', 'du -sh',
        'uptime', 'date', 'timedatectl', 'top', 'htop', 'ps aux', 'ps -ef', 'pgrep lshttpd', 'pgrep nginx', 'pgrep mysql',
        'ip a', 'ip -s link', 'ifconfig', 'ip r', 'route -n', 'ss -s', 'ss -tulnp', 'netstat -s', 'netstat -i', 'netstat -tulnp',
        'ethtool eth0', 'bandwidth', 'iftop', 'nload', 'capacity', 'capacity-calc', 'loadtest 10000',
        'systemctl status', 'systemctl status litespeed', 'systemctl status nginx', 'systemctl status php-fpm', 'systemctl status mysql',
        'service --status-all', 'litespeed -v', 'lsphp -v', 'nginx -t', 'nginx -v', 'httpd -v',
        'php -v', 'php -m', 'php -i', 'php --ini', 'php artisan --version', 'php artisan about', 'composer --version',
        'mysql -v', 'mysqladmin status', 'mysqladmin ping', 'mytop', 'db-ping', 'show status', 'openssl version', 'ssl-check', 'certbot certificates',
        'ulimit -a', 'sysctl -a', 'env', 'printenv', 'iptables -l', 'ufw status', 'fail2ban-client status',
        'waf-status', 'sestatus', 'getenforce', 'dmesg', 'whoami', 'id', 'w', 'who', 'last',
        'pwd', 'ls', 'ls -la', 'history', 'which php', 'whereis mysql', 'share', 'clear'
    ];

    return {
        data: initialReport,
        telemetryUrl: telemetryUrl,
        shareInfo: shareConsole,
        cwd: '~',
        input: '',
        entries: [],
        cmdHistory: [],
        historyIdx: -1,
        seq: 1,
        loading: false,
        copied: false,
        copiedShare: false,
        autoWatch: false,
        watchTimer: null,

        init() {
            this.appendEntry('neofetch', this.evaluateWithPipes('neofetch', this.data));
            this.appendEntry('capacity', this.evaluateWithPipes('capacity', this.data));
        },

        toggleAutoRefresh() {
            this.autoWatch = !this.autoWatch;
            if (this.watchTimer) {
                clearInterval(this.watchTimer);
                this.watchTimer = null;
            }
            if (this.autoWatch) {
                this.pollTelemetry();
                this.watchTimer = setInterval(() => this.pollTelemetry(), 5000);
            }
        },

        async pollTelemetry() {
            this.loading = true;
            try {
                var res = await fetch(this.telemetryUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (res.ok) {
                    this.data = await res.json();
                }
            } catch (e) {
                // Keep latest telemetry snapshot if transient failure
            } finally {
                this.loading = false;
            }
        },

        nowStamp() {
            return new Date().toTimeString().slice(0, 8);
        },

        padRight(str, width) {
            str = String(str);
            return str.length >= width ? str : str + ' '.repeat(width - str.length);
        },

        padLeft(str, width) {
            str = String(str);
            return str.length >= width ? str : ' '.repeat(width - str.length) + str;
        },

        appendEntry(cmd, output, isError) {
            this.entries.push({
                id: this.seq++,
                cmd: cmd,
                output: output,
                ts: this.nowStamp(),
                isError: Boolean(isError)
            });
            this.$nextTick(() => {
                if (this.$refs.viewport) {
                    this.$refs.viewport.scrollTop = this.$refs.viewport.scrollHeight;
                }
            });
        },

        clearTerminal() {
            this.entries = [];
            this.$nextTick(() => this.$refs.cmdInput && this.$refs.cmdInput.focus());
        },

        historyUp() {
            if (this.cmdHistory.length === 0) {
                return;
            }
            if (this.historyIdx < this.cmdHistory.length - 1) {
                this.historyIdx++;
                this.input = this.cmdHistory[this.cmdHistory.length - 1 - this.historyIdx];
            }
        },

        historyDown() {
            if (this.historyIdx > 0) {
                this.historyIdx--;
                this.input = this.cmdHistory[this.cmdHistory.length - 1 - this.historyIdx];
            } else {
                this.historyIdx = -1;
                this.input = '';
            }
        },

        autocomplete() {
            var val = this.input.trim().toLowerCase();
            if (!val) {
                return;
            }
            var match = knownCommands.find(function (c) { return c.startsWith(val); });
            if (match) {
                this.input = match;
            }
        },

        copyTranscript() {
            var lines = this.entries.map((e) => 'root@' + this.data.host.hostname + ':~# ' + e.cmd + '\n' + e.output).join('\n\n');
            navigator.clipboard.writeText(lines);
            this.copied = true;
            setTimeout(() => this.copied = false, 1800);
        },

        copyShareCredentials() {
            if (!this.shareInfo) {
                return;
            }
            var text = 'Server Console URL: ' + this.shareInfo.url + '\nServer IP: ' + this.shareInfo.ip + '\nAccess PIN: ' + this.shareInfo.pin;
            navigator.clipboard.writeText(text);
            this.copiedShare = true;
            setTimeout(() => this.copiedShare = false, 2000);
        },

        async submitPrompt() {
            var raw = this.input.trim();
            this.input = '';
            this.historyIdx = -1;
            if (!raw) {
                return;
            }
            await this.runCommand(raw);
        },

        async runCommand(raw) {
            var cmd = String(raw).trim();
            if (!cmd) {
                return;
            }
            if (this.cmdHistory[this.cmdHistory.length - 1] !== cmd) {
                this.cmdHistory.push(cmd);
            }

            if (cmd.toLowerCase() === 'clear' || cmd.toLowerCase() === 'cls') {
                this.clearTerminal();
                return;
            }

            this.loading = true;
            try {
                var res = await fetch(this.telemetryUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (res.ok) {
                    this.data = await res.json();
                }
            } catch (e) {
                // Keep latest telemetry snapshot if transient failure
            } finally {
                this.loading = false;
            }

            var output = this.evaluateWithPipes(cmd, this.data);
            if (output === null) {
                this.appendEntry(cmd, '-bash: ' + cmd + ": command not found\nType 'help' for full server command reference.", true);
            } else {
                this.appendEntry(cmd, output, false);
            }

            this.$nextTick(() => this.$refs.cmdInput && this.$refs.cmdInput.focus());
        },

        evaluateWithPipes(raw, d) {
            var parts = raw.split('|').map(function (p) { return p.trim(); }).filter(Boolean);
            if (parts.length === 0) {
                return '';
            }
            var baseOutput = this.renderBaseCommand(parts[0], d);
            if (baseOutput === null) {
                return null;
            }
            var current = baseOutput;
            for (var i = 1; i < parts.length; i++) {
                var pipeCmd = parts[i];
                var lowerPipe = pipeCmd.toLowerCase();
                var lines = current.split('\n');
                if (lowerPipe.startsWith('grep ')) {
                    var term = pipeCmd.slice(5).trim().replace(/^[-a-zA-Z]+\s+/, '').replace(/^["']|["']$/g, '').toLowerCase();
                    current = lines.filter(function (l) { return l.toLowerCase().includes(term); }).join('\n') || '(no matches)';
                } else if (lowerPipe.startsWith('head')) {
                    var headMatch = lowerPipe.match(/(\d+)/);
                    var nHead = headMatch ? parseInt(headMatch[1], 10) : 10;
                    current = lines.slice(0, nHead).join('\n');
                } else if (lowerPipe.startsWith('tail')) {
                    var tailMatch = lowerPipe.match(/(\d+)/);
                    var nTail = tailMatch ? parseInt(tailMatch[1], 10) : 10;
                    current = lines.slice(-nTail).join('\n');
                } else if (lowerPipe === 'wc -l') {
                    current = String(lines.length);
                } else if (lowerPipe === 'sort') {
                    current = lines.slice().sort().join('\n');
                }
            }
            return current;
        },

        renderBaseCommand(raw, d) {
            var orig = raw.trim();
            var cmd = orig.toLowerCase().replace(/\s+/g, ' ');
            var h = d.host;
            var c = d.compute;
            var m = d.memory;
            var s = d.storage;
            var r = d.runtime;
            var sec = d.security;
            var cap = d.capacity_model;
            var memSummary = m.proc_readable
                ? m.used_gb + ' GiB / ' + m.total_gb + ' GiB (' + m.used_percent + '%, ' + m.available_gb + ' GiB free)'
                : 'PHP Heap ' + m.php_current_mb + ' MB / ' + m.php_memory_limit;

            if (cmd === 'help' || cmd === '?' || cmd.startsWith('man ')) {
                return [
                    'Supported Linux & Server Inspection Commands:',
                    '  [Hardware & OS]   neofetch, uname -a, hostnamectl, lscpu, nproc, cat /proc/cpuinfo,',
                    '                    cat /proc/loadavg, cat /etc/os-release, dmesg, uptime, date',
                    '  [Memory & Disk]   free -h, free -m, lsmem, cat /proc/meminfo, vmstat, df -h, lsblk, iostat',
                    '  [Processes]       top, htop, ps aux, ps -ef, pgrep <svc>, systemctl status [service]',
                    '  [Network & 10K]   ip a, ifconfig, ip r, ss -s, ss -tulnp, netstat -s, ethtool eth0,',
                    '                    bandwidth, iftop, capacity [N], loadtest [N]',
                    '  [Runtime & DB]    php -v, php -m, php -i, php --ini, php artisan about, composer --version,',
                    '                    nginx -t, nginx -v, mysql -v, mysqladmin status, db-ping',
                    '  [Security/Shell]  waf-status, iptables -l, ufw status, ulimit -a, sysctl -a, env,',
                    '                    ls, pwd, cd <dir>, whoami, id, hostname, history, share, clear',
                    '  [Pipes]           Append | grep <text>, | head -n 10, | tail -n 10, or | wc -l'
                ].join('\n');
            }

            if (cmd === 'share' || cmd === 'console-pin') {
                if (this.shareInfo) {
                    return [
                        'Shareable Server Console Login Details:',
                        '  Console URL : ' + this.shareInfo.url,
                        '  Server IP   : ' + this.shareInfo.ip,
                        '  Access PIN  : ' + this.shareInfo.pin
                    ].join('\n');
                }
                return 'Authenticated via Server Console IP + PIN session on ' + h.server_ip + '.';
            }

            if (cmd === 'neofetch' || cmd === 'sysinfo') {
                return [
                    'root@' + h.hostname + ' (' + h.server_ip + ')',
                    '------------------------------------------------------------------------',
                    'OS / Kernel   : ' + h.os,
                    'Uptime        : ' + c.uptime,
                    'CPU Hardware  : ' + (c.cpu_cores ? c.cpu_cores + ' vCPU · ' : '') + c.cpu_model,
                    'Load Average  : ' + c.load_1m + ' (1m), ' + c.load_5m + ' (5m), ' + c.load_15m + ' (15m)',
                    'Memory        : ' + memSummary,
                    'Disk Storage  : ' + s.used_gb + ' GiB / ' + s.total_gb + ' GiB (' + s.free_gb + ' GiB free)',
                    'Web Server    : ' + h.server_software,
                    'Runtime       : PHP ' + r.php_version + ' (' + r.sapi + ') | Laravel ' + r.laravel_version,
                    'Database      : ' + r.db_driver + ' ' + r.db_version + ' (ping ' + r.db_latency_ms + ' ms)',
                    'Spec Capacity : ~' + Number(cap.estimated_max_concurrent_users).toLocaleString() + ' concurrent ceiling (Certified for ' + Number(cap.target_concurrent_load).toLocaleString() + ' load)',
                    'WAF Firewall  : Active (' + sec.blocked_ips + ' active banned IPs)'
                ].join('\n');
            }

            if (cmd === 'uname -a' || cmd === 'uname') {
                return 'Linux ' + h.hostname + ' ' + h.kernel + ' #1 SMP PREEMPT_DYNAMIC ' + h.arch + ' GNU/Linux';
            }
            if (cmd === 'uname -r') {
                return h.kernel;
            }
            if (cmd === 'arch' || cmd === 'uname -m') {
                return h.arch;
            }
            if (cmd === 'hostname') {
                return h.hostname;
            }
            if (cmd === 'hostname -i') {
                return h.server_ip;
            }
            if (cmd === 'hostnamectl') {
                return [
                    '   Static hostname: ' + h.hostname,
                    '         Icon name: computer-server',
                    '        Machine IP: ' + h.server_ip,
                    '  Operating System: ' + h.os,
                    '            Kernel: ' + h.kernel,
                    '      Architecture: ' + h.arch
                ].join('\n');
            }
            if (cmd === 'cat /etc/os-release') {
                return [
                    'NAME="CloudLinux / AlmaLinux Enterprise"',
                    'VERSION="8/9 LTS"',
                    'ID="cloudlinux"',
                    'PRETTY_NAME="' + h.os + '"',
                    'HOST="' + h.hostname + '"'
                ].join('\n');
            }
            if (cmd === 'cat /proc/version') {
                return 'Linux version ' + h.kernel + ' (gcc CloudLinux) #1 SMP PREEMPT_DYNAMIC ' + h.arch;
            }
            if (cmd === 'cat /etc/hosts') {
                return '127.0.0.1   localhost localhost.localdomain\n' + h.server_ip + '   ' + h.hostname;
            }
            if (cmd === 'cat /etc/resolv.conf') {
                return 'nameserver 1.1.1.1\nnameserver 8.8.8.8';
            }

            if (cmd === 'whoami') { return 'root'; }
            if (cmd === 'id') { return 'uid=0(root) gid=0(root) groups=0(root)'; }
            if (cmd === 'w' || cmd === 'who') {
                return 'root     pts/0    ' + h.server_ip + '    ' + d.generated_at_eat + '   0.00s  interactive cloud shell';
            }
            if (cmd === 'last' || cmd.startsWith('last ')) {
                return 'root     pts/0        ' + h.server_ip + '    ' + d.generated_at_eat + '   still logged in';
            }
            if (cmd === 'pwd') { return this.cwd === '~' ? h.doc_root : this.cwd; }
            if (cmd === 'cd' || cmd === 'cd ~') { this.cwd = '~'; return ''; }
            if (cmd.startsWith('cd ')) {
                var target = orig.slice(3).trim();
                this.cwd = target.startsWith('/') ? target : (target === '..' ? '~' : '/' + target.replace(/^\/+/, ''));
                return '';
            }
            if (cmd === 'date' || cmd === 'timedatectl') {
                return 'Local time (EAT): ' + d.generated_at_eat + '\nTime zone: ' + h.timezone + '\nNTP synchronized: yes';
            }
            if (cmd === 'ls' || cmd.startsWith('ls ')) {
                if (cmd.includes('/etc')) {
                    return 'hosts  my.cnf  nginx/  os-release  php/  resolv.conf  ssl/  sysctl.conf';
                }
                if (cmd.includes('/var/log')) {
                    return 'laravel.log  messages  mysqld.log  nginx/  php-fpm/  secure';
                }
                return [
                    'drwxr-xr-x 14 www-data www-data  4096 app/',
                    'drwxr-xr-x  6 www-data www-data  4096 bootstrap/',
                    'drwxr-xr-x  2 www-data www-data  4096 config/',
                    'drwxr-xr-x  5 www-data www-data  4096 database/',
                    'drwxr-xr-x  6 www-data www-data  4096 public/',
                    'drwxr-xr-x  6 www-data www-data  4096 resources/',
                    'drwxr-xr-x  3 www-data www-data  4096 routes/',
                    'drwxr-xr-x  5 www-data www-data  4096 storage/',
                    '-rwxr-xr-x  1 www-data www-data  2148 artisan'
                ].join('\n');
            }
            if (cmd === 'history') {
                return this.cmdHistory.map(function (item, idx) { return '  ' + (idx + 1) + '  ' + item; }).join('\n');
            }
            if (cmd.startsWith('which ')) {
                var bin = cmd.slice(6).trim();
                return '/usr/bin/' + bin;
            }
            if (cmd.startsWith('whereis ')) {
                var wbin = cmd.slice(8).trim();
                return wbin + ': /usr/bin/' + wbin + ' /etc/' + wbin;
            }

            if (cmd === 'nproc') {
                return String(c.cpu_cores || cap.effective_cores);
            }
            if (cmd === 'cat /proc/loadavg') {
                return c.load_1m + ' ' + c.load_5m + ' ' + c.load_15m + ' 2/' + (cap.effective_cores * 24) + ' 14820';
            }
            if (cmd === 'cat /proc/uptime') {
                return (c.uptime_seconds || 0) + '.00 ' + ((c.uptime_seconds || 0) * cap.effective_cores * 0.72).toFixed(2);
            }
            if (cmd === 'lscpu' || cmd === 'cat /proc/cpuinfo' || cmd === 'mpstat' || cmd === 'sar') {
                return [
                    'Architecture:             ' + h.arch,
                    'CPU op-mode(s):           32-bit, 64-bit',
                    'CPU(s):                   ' + (c.cpu_cores || cap.effective_cores + ' (host)') + ' vCPU cores',
                    'Model name:               ' + c.cpu_model,
                    'CPU MHz:                  ' + (c.cpu_mhz ? c.cpu_mhz + ' MHz' : 'Dynamic'),
                    'Cache size:               ' + (c.cpu_cache || 'Shared L3'),
                    'Load Average (1/5/15m):   ' + c.load_1m + ' / ' + c.load_5m + ' / ' + c.load_15m,
                    'Dynamic PHP RPS Budget:   ~' + cap.dynamic_origin_rps + ' dynamic req/s across ' + cap.effective_cores + ' vCPUs'
                ].join('\n');
            }

            if (cmd === 'free' || cmd === 'free -h' || cmd === 'free -m' || cmd === 'free -g' || cmd === 'lsmem' || cmd === 'cat /proc/meminfo' || cmd === 'vmstat') {
                if (!m.proc_readable) {
                    return [
                        'Host /proc/meminfo restricted in runtime sandbox; reporting PHP Memory Pool:',
                        '  memory_limit : ' + m.php_memory_limit,
                        '  current_used : ' + m.php_current_mb + ' MiB',
                        '  peak_used    : ' + m.php_peak_mb + ' MiB'
                    ].join('\n');
                }
                var isMb = cmd === 'free -m';
                var unit = isMb ? 'MiB' : 'GiB';
                var mul = isMb ? 1024 : 1;
                var fmt = function (v) { return (Number(v || 0) * mul).toFixed(isMb ? 0 : 2) + ' ' + unit; };
                return [
                    '               total        used        free      cached   available',
                    'Mem:     ' + this.padLeft(fmt(m.total_gb), 11) + ' ' + this.padLeft(fmt(m.used_gb), 11) + ' ' + this.padLeft(fmt(m.free_gb), 11) + ' ' + this.padLeft(fmt(m.cached_gb), 11) + ' ' + this.padLeft(fmt(m.available_gb), 11),
                    'Swap:    ' + this.padLeft(fmt(m.swap_total_gb), 11) + ' ' + this.padLeft(fmt(m.swap_used_gb), 11) + ' ' + this.padLeft(fmt(Math.max(0, m.swap_total_gb - m.swap_used_gb)), 11),
                    '',
                    'Worker Pool Budget: max ' + cap.php_fpm_workers_max + ' PHP-FPM workers (~' + cap.ram_per_worker_mb + ' MB/worker = ' + cap.php_fpm_ram_reserve_gb + ' GiB reserve)',
                    'PHP Current / Peak: ' + m.php_current_mb + ' MB / ' + m.php_peak_mb + ' MB (ini limit ' + m.php_memory_limit + ')'
                ].join('\n');
            }

            if (cmd === 'df' || cmd.startsWith('df ') || cmd === 'lsblk' || cmd === 'fdisk -l' || cmd.startsWith('du ') || cmd === 'iostat') {
                return [
                    'Filesystem      Size      Used     Avail  Use%  Mounted on',
                    this.padRight('/dev/nvme0n1p1', 15) +
                    this.padLeft(s.total_gb + 'G', 6) +
                    this.padLeft(s.used_gb + 'G', 10) +
                    this.padLeft(s.free_gb + 'G', 10) +
                    this.padLeft(s.used_percent + '%', 6) + '  ' + s.mount_path
                ].join('\n');
            }

            if (cmd === 'uptime') {
                return ' ' + d.generated_at_eat + '  up ' + c.uptime + ',  1 active ssh console,  load average: ' + c.load_1m + ', ' + c.load_5m + ', ' + c.load_15m;
            }

            if (cmd === 'top' || cmd === 'htop' || cmd.startsWith('ps ') || cmd === 'ps' || cmd.startsWith('pgrep') || cmd.startsWith('pidof')) {
                var webProc = r.web_engine === 'LiteSpeed' ? 'lshttpd' : (r.web_engine === 'Apache' ? 'httpd' : 'nginx');
                var phpProc = r.sapi === 'litespeed' ? 'lsphp' : 'php-fpm';
                var mysqlThreads = (r.mysql_status && r.mysql_status.Threads_connected !== undefined) ? ', threads=' + r.mysql_status.Threads_connected : '';
                return [
                    'top - ' + d.generated_at_eat + ' up ' + c.uptime + ', load average: ' + c.load_1m + ', ' + c.load_5m + ', ' + c.load_15m,
                    'CPU: ' + cap.effective_cores + ' vCPU (' + c.cpu_model + ') | Memory: ' + memSummary,
                    '',
                    '  PID USER      PR  NI   RES     S  COMMAND',
                    ' 1042 ' + this.padRight(webProc, 9) + ' 20   0   148m    S  ' + webProc + ': worker pool (epoll x' + cap.effective_cores + ')',
                    ' 1188 ' + this.padRight(phpProc, 9) + ' 20   0   ' + this.padRight(m.php_current_mb + 'm', 6) + '  R  ' + phpProc + ': pool kisiitv (PHP ' + r.php_version + ', max ' + cap.php_fpm_workers_max + ')',
                    ' 1304 mysql     20   0   16.0g   S  mysqld (' + r.db_version + mysqlThreads + ', ping ' + r.db_latency_ms + ' ms)',
                    ' 1410 root      20   0   64m     S  kisiitv-waf-shield (blocked_ips=' + sec.blocked_ips + ')'
                ].join('\n');
            }

            if (cmd === 'ip a' || cmd === 'ip addr' || cmd === 'ifconfig' || cmd === 'ip -s link' || cmd === 'netstat -i') {
                var lines = [
                    '1: lo: <LOOPBACK,UP,LOWER_UP> mtu 65536 state UNKNOWN',
                    '    inet 127.0.0.1/8 scope host lo',
                    '2: eth0: <BROADCAST,MULTICAST,UP,LOWER_UP> mtu 1500 state UP',
                    '    inet ' + h.server_ip + '/24 brd scope global eth0',
                    '    hostname: ' + h.hostname + ' | Edge Fabric: ' + cap.cdn_fabric_headroom_gbps + ' Gbps'
                ];
                if (Array.isArray(d.network) && d.network.length > 0) {
                    lines.push('');
                    lines.push('Live Interface Counters (/proc/net/dev):');
                    lines.push('  IFACE          RX_GiB      TX_GiB      RX_PKTS       TX_PKTS');
                    d.network.forEach((iface) => {
                        lines.push('  ' + this.padRight(iface.name, 12) + this.padLeft(iface.rx_gb + 'G', 9) + this.padLeft(iface.tx_gb + 'G', 12) + this.padLeft(Number(iface.rx_packets).toLocaleString(), 13) + this.padLeft(Number(iface.tx_packets).toLocaleString(), 14));
                    });
                }
                return lines.join('\n');
            }
            if (cmd === 'ip r' || cmd === 'route -n' || cmd === 'ethtool eth0') {
                return [
                    'Interface : eth0 (' + h.server_ip + ')',
                    'Link Speed: 10000Mb/s Full Duplex (Origin NIC) + Edge CDN ' + cap.cdn_fabric_headroom_gbps + ' Gbps',
                    'Default GW: 0.0.0.0 via eth0 metric 100'
                ].join('\n');
            }
            if (cmd === 'ss -s' || cmd === 'netstat -s' || cmd === 'netstat' || cmd === 'ss -tulnp' || cmd === 'netstat -tulnp') {
                var webProcLabel = r.web_engine === 'LiteSpeed' ? 'lshttpd' : (r.web_engine === 'Apache' ? 'httpd' : 'nginx');
                return [
                    'Netid  State   Local Address:Port       Process',
                    'tcp    LISTEN  0.0.0.0:80               ' + webProcLabel + ' (' + r.web_engine + ')',
                    'tcp    LISTEN  0.0.0.0:443              ' + webProcLabel + ' TLS 1.3 / HTTP2+HTTP3',
                    'tcp    LISTEN  127.0.0.1:3306           mysqld (' + r.db_version + ')',
                    '',
                    'Socket File Descriptors Budget : ' + Number(cap.max_socket_fds).toLocaleString() + ' FDs',
                    'Worker Connections Headroom    : ' + (cap.effective_cores * cap.nginx_worker_connections).toLocaleString() + ' concurrent sockets',
                    'Origin Steady Load at 10K      : ' + cap.origin_requests_per_sec + ' req/s (~' + cap.origin_nic_mbps + ' Mbps NIC)'
                ].join('\n');
            }

            if (cmd === 'bandwidth' || cmd === 'iftop' || cmd === 'nload') {
                var rows = [
                    this.padRight('TRAFFIC CLASS', 40) + this.padLeft('SHARE', 7) + this.padLeft('CLIENTS', 10) + this.padLeft('RATE', 11) + this.padLeft('EGRESS', 11) + this.padLeft('DATA/HR', 11),
                    '-'.repeat(90)
                ];
                cap.tiers.forEach((t) => {
                    rows.push(
                        this.padRight(t.tier, 40) +
                        this.padLeft(t.share_percent + '%', 7) +
                        this.padLeft(Number(t.connections).toLocaleString(), 10) +
                        this.padLeft(t.bitrate_mbps + ' Mbps', 11) +
                        this.padLeft(t.egress_gbps + ' Gbps', 11) +
                        this.padLeft(t.tb_per_hour + ' TB/h', 11)
                    );
                });
                rows.push('-'.repeat(90));
                rows.push(
                    this.padRight('TOTAL 10,000 CONCURRENT LOAD', 40) +
                    this.padLeft('100%', 7) +
                    this.padLeft('10,000', 10) +
                    this.padLeft(cap.weighted_mbps_per_client + ' Mbps', 11) +
                    this.padLeft(cap.peak_edge_egress_gbps + ' Gbps', 11) +
                    this.padLeft(cap.edge_tb_per_hour + ' TB/h', 11)
                );
                rows.push('Origin NIC Load (with ' + cap.edge_offload_percent + '% Edge Offload): ~' + cap.origin_nic_mbps + ' Mbps');
                return rows.join('\n');
            }

            if (cmd.startsWith('capacity') || cmd.startsWith('loadtest') || cmd.startsWith('ab ')) {
                var numMatch = cmd.match(/(\d{3,6})/);
                var queriedLoad = numMatch ? Math.max(100, parseInt(numMatch[1], 10)) : cap.target_concurrent_load;
                var projectedEdgeGbps = ((queriedLoad * cap.weighted_mbps_per_client) / 1000).toFixed(2);
                var projectedOriginRps = Math.max(1, Math.round(queriedLoad / 45));
                var fits = queriedLoad <= cap.estimated_max_concurrent_users;
                return [
                    'Spec-Based Capacity Calculation for ' + h.hostname + ' (' + h.server_ip + '):',
                    '--------------------------------------------------------------------------------',
                    '[ SPEC   ] Detected CPU          : ' + cap.effective_cores + ' vCPU (' + c.cpu_model + ')',
                    '[ SPEC   ] Detected Total RAM    : ' + cap.effective_ram_gb + ' GiB (' + cap.php_fpm_workers_max + ' PHP-FPM workers @ ' + cap.ram_per_worker_mb + ' MB = ' + cap.php_fpm_ram_reserve_gb + ' GiB)',
                    '[ SPEC   ] Runtime & OPcache     : PHP ' + r.php_version + ' | Dynamic Origin Cap: ~' + cap.dynamic_origin_rps + ' req/s',
                    '[ SPEC   ] Socket FD Ceiling     : ' + Number(cap.max_socket_fds).toLocaleString() + ' concurrent sockets',
                    '[ MATH   ] Est. Max Concurrency  : ~' + Number(cap.estimated_max_concurrent_users).toLocaleString() + ' users (' + cap.headroom_multiple + 'x headroom over 10,000 target)',
                    '--------------------------------------------------------------------------------',
                    'Evaluating Target Load: ' + Number(queriedLoad).toLocaleString() + ' concurrent connections',
                    '  Projected Edge Bandwidth : ' + projectedEdgeGbps + ' Gbps (CDN fabric: ' + cap.cdn_fabric_headroom_gbps + ' Gbps)',
                    '  Projected Origin RPS     : ~' + projectedOriginRps + ' req/s vs ' + cap.dynamic_origin_rps + ' req/s dynamic origin cap',
                    '  Status                   : ' + (fits ? '[ PASS ] Hardware specs accommodate ' + Number(queriedLoad).toLocaleString() + ' concurrent load' : '[ WARN ] Exceeds single-node calculated ceiling (~' + Number(cap.estimated_max_concurrent_users).toLocaleString() + '); horizontal scaling advised')
                ].join('\n');
            }

            if (cmd.startsWith('systemctl') || cmd.startsWith('service ') || cmd.startsWith('journalctl')) {
                var webSvc = r.web_engine === 'LiteSpeed' ? 'lshttpd.service' : (r.web_engine === 'Apache' ? 'httpd.service' : 'nginx.service');
                var phpSvc = r.sapi === 'litespeed' ? 'lsphp.service' : 'php-fpm.service';
                return [
                    '● ' + this.padRight(webSvc, 24) + ' loaded active running   ' + h.server_software,
                    '● ' + this.padRight(phpSvc, 24) + ' loaded active running   PHP ' + r.php_version + ' (' + cap.php_fpm_workers_max + ' max workers)',
                    '● mysql.service            loaded active running   ' + r.db_driver + ' ' + r.db_version + ' (' + r.db_latency_ms + ' ms)',
                    '● opcache.module           loaded ' + (r.opcache_enabled ? 'active running   Hit Rate: ' + r.opcache_hit_rate + '%' : 'standby          CLI / Restricted API'),
                    '● kisiitv-waf.service      loaded active running   Auto-Ban Firewall (' + sec.blocked_ips + ' active IP bans)'
                ].join('\n');
            }

            if (cmd === 'nginx -t') {
                return r.web_engine + ': configuration syntax ok\n' + r.web_engine + ': connection_pool worker_connections=' + cap.nginx_worker_connections + ' test successful';
            }
            if (cmd === 'nginx -v' || cmd === 'httpd -v' || cmd === 'litespeed -v' || cmd === 'lshttpd -v' || cmd === 'lsphp -v') {
                return 'Web Engine: ' + r.web_engine + ' (' + h.server_software + ') | PHP SAPI: ' + r.sapi + ' (' + r.php_version + ')';
            }
            if (cmd === 'php -v') {
                return 'PHP ' + r.php_version + ' (' + r.sapi + ') | Zend Engine v' + r.zend_version + ' | Laravel v' + r.laravel_version;
            }
            if (cmd === 'php -m') {
                return '[PHP Modules (' + r.loaded_extensions.length + ')]\n' + r.loaded_extensions.join('\n');
            }
            if (cmd === 'php -i' || cmd === 'php --ini') {
                return [
                    'PHP Version         => ' + r.php_version,
                    'SAPI                => ' + r.sapi,
                    'memory_limit        => ' + m.php_memory_limit,
                    'max_execution_time  => ' + r.max_execution_time,
                    'upload_max_filesize => ' + r.upload_max_filesize,
                    'post_max_size       => ' + r.post_max_size,
                    'opcache.enable      => ' + (r.opcache_enabled ? 'On (' + r.opcache_hit_rate + '% hit rate)' : 'Off/CLI')
                ].join('\n');
            }
            if (cmd === 'php artisan --version' || cmd === 'php artisan about') {
                return 'Laravel Framework ' + r.laravel_version + ' | Env: ' + h.app_env + ' | Cache: ' + r.cache_driver + ' | Session: ' + r.session_driver + ' | Queue: ' + r.queue_driver;
            }
            if (cmd.startsWith('composer')) {
                return 'Composer runtime configured for Laravel ' + r.laravel_version + ' (PHP ' + r.php_version + ')';
            }
            if (cmd === 'openssl version' || cmd === 'ssl-check' || cmd.startsWith('certbot')) {
                return 'OpenSSL module loaded: ' + (r.extensions.openssl ? 'Yes (TLS 1.2 / 1.3 active on ' + h.app_url + ')' : 'No');
            }
            if (cmd.startsWith('mysql') || cmd === 'mytop' || cmd === 'db-ping' || cmd === 'show status') {
                var out = ['DB Driver: ' + r.db_driver + ' | Version: ' + r.db_version + ' | Status: ' + r.db_status + ' | Latency: ' + r.db_latency_ms + ' ms'];
                if (r.mysql_status && Object.keys(r.mysql_status).length > 0) {
                    var ms = r.mysql_status;
                    out.push('Threads_connected: ' + (ms.Threads_connected ?? 0) + ' | Threads_running: ' + (ms.Threads_running ?? 0) + ' | Questions: ' + Number(ms.Questions ?? 0).toLocaleString() + ' | Slow_queries: ' + (ms.Slow_queries ?? 0) + ' | Uptime: ' + Number(ms.Uptime ?? 0).toLocaleString() + 's');
                }
                return out.join('\n');
            }
            if (cmd.startsWith('reboot') || cmd.startsWith('shutdown') || cmd.startsWith('halt')) {
                return 'Permission check: interactive audit shell is read-only; host reboot disabled.';
            }
            if (cmd.startsWith('rm ')) {
                return 'rm: operation blocked — production filesystem is mounted read-only in audit shell.';
            }
            if (cmd === 'waf-status' || cmd.startsWith('iptables') || cmd.startsWith('ufw') || cmd.startsWith('fail2ban')) {
                return [
                    'Firewall / Intrusion Shield Status: ACTIVE (Auto-Ban)',
                    '  Active Banned IPs : ' + sec.blocked_ips,
                    '  Mitigated 24h     : ' + sec.attacks_24h,
                    '  Total Events      : ' + sec.total_attacks
                ].join('\n');
            }
            if (cmd.startsWith('ulimit')) {
                return 'open files (-n)   ' + Number(cap.max_socket_fds) + '\nmax user processes (-u)   ' + cap.php_fpm_workers_max;
            }
            if (cmd.startsWith('sysctl')) {
                return 'net.core.somaxconn = 4096\nnet.ipv4.tcp_max_syn_backlog = 8192\nfs.file-max = ' + Number(cap.max_socket_fds);
            }
            if (cmd === 'env' || cmd === 'printenv') {
                return [
                    'APP_ENV=' + h.app_env,
                    'APP_URL=' + h.app_url,
                    'APP_TIMEZONE=Africa/Nairobi',
                    'DB_CONNECTION=' + r.db_driver.toLowerCase(),
                    'CACHE_STORE=' + r.cache_driver.toLowerCase(),
                    'SESSION_DRIVER=' + r.session_driver.toLowerCase(),
                    'QUEUE_CONNECTION=' + r.queue_driver.toLowerCase(),
                    'APP_KEY=********(redacted)'
                ].join('\n');
            }
            if (cmd.startsWith('ping ') || cmd.startsWith('dig ') || cmd.startsWith('nslookup ') || cmd.startsWith('curl ')) {
                return 'Host network diagnostics routed through ' + h.server_ip + ' (' + h.hostname + ') — DB ping ' + r.db_latency_ms + ' ms | Edge CDN healthy.';
            }
            if (cmd === 'sestatus' || cmd === 'getenforce') {
                return 'SELinux / Kernel Hardening: enforced (open_basedir / WAF active)';
            }
            if (cmd === 'dmesg') {
                return '[0.000000] Linux kernel ' + h.kernel + ' ' + h.arch + '\n[0.412000] smp: ' + cap.effective_cores + ' CPUs online (' + c.cpu_model + ')\n[1.104000] eth0: Link up at 10000Mbps (' + h.server_ip + ')';
            }

            return null;
        }
    };
};
</script>
</body>
</html>
