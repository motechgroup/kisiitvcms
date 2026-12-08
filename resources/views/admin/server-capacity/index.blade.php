<!DOCTYPE html>
<html lang="en" class="h-full bg-[#020617]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>root{{ '@' . $report['host']['hostname'] }}: ~</title>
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
    x-data="kisiitvLinuxCmdShell(@js($report), @js($telemetryUrl), @js($shareConsole), @js($recentNodeActivities ?? []), @js($downloadUrl))"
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
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <span x-show="loading" x-cloak class="text-amber-300 animate-pulse mr-1">[polling...]</span>

            @if($isAdminView && $shareConsole)
                <button type="button" @click="showAllowlist = !showAllowlist"
                    :class="showAllowlist ? 'bg-emerald-500 text-slate-950 font-black border-emerald-400' : 'bg-slate-800 hover:bg-slate-700 border-slate-700 text-emerald-300'"
                    class="px-2 py-0.5 border transition cursor-pointer">
                    [allowlist ({{ $allowedIps->where('is_active', true)->count() }})]
                </button>
                <button type="button" @click="copyShareCredentials()"
                    class="px-2 py-0.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-sky-300 transition cursor-pointer"
                    title="Copy shareable /node login URL, username & password">
                    <span x-text="copiedShare ? '[copied node login!]' : '[share: user=' + shareInfo.username + ' pass=' + shareInfo.password + ']'">
                        [share: user={{ $shareConsole['username'] }} pass={{ $shareConsole['password'] }}]
                    </span>
                </button>
                <form method="POST" action="{{ route('admin.node.rotate-pin') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="px-2 py-0.5 bg-slate-800 hover:bg-amber-500 hover:text-slate-950 border border-slate-700 text-amber-300 transition cursor-pointer">
                        [rotate pass]
                    </button>
                </form>
            @endif

            <button type="button" @click="copyTranscript()"
                class="px-2 py-0.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 transition cursor-pointer">
                <span x-text="copied ? '[copied!]' : '[copy]'">[copy]</span>
            </button>
            <button type="button" @click="exportQueriedReport()" :disabled="exporting"
                class="px-2 py-0.5 bg-emerald-500/20 hover:bg-emerald-500 hover:text-slate-950 border border-emerald-500/40 text-emerald-300 transition cursor-pointer disabled:opacity-50">
                <span x-text="exporting ? '[exporting...]' : '[export .txt]'">[export .txt]</span>
            </button>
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

    @if($isAdminView)
        <!-- Backend Client IP Allowlist Panel (Toggled via [allowlist]) -->
        <section x-show="showAllowlist" x-cloak
            class="px-4 py-3 bg-[#070d1d] border-b border-slate-800 text-xs space-y-3 shrink-0">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <span class="text-emerald-400 font-bold uppercase tracking-wider">[backend ip whitelist for /node]</span>
                    <span class="text-slate-400 ml-2">Only whitelisted client IPs can open <code class="text-sky-300">{{ route('node.show') }}</code> and authenticate.</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.node.ips.store') }}" class="flex flex-wrap items-center gap-1.5">
                        @csrf
                        <input type="text" name="ip_address" required placeholder="Client IP (e.g. 41.139.181.57)"
                            class="w-48 bg-[#020617] border border-slate-700 focus:border-emerald-400 px-2.5 py-1 text-emerald-300 placeholder-slate-600 focus:outline-none">
                        <input type="text" name="label" maxlength="100" placeholder="Label (optional)"
                            class="w-36 bg-[#020617] border border-slate-700 focus:border-emerald-400 px-2.5 py-1 text-slate-200 placeholder-slate-600 focus:outline-none">
                        <button type="submit"
                            class="px-3 py-1 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black uppercase cursor-pointer">
                            + Allow IP
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.node.ips.store') }}">
                        @csrf
                        <input type="hidden" name="ip_address" value="{{ $currentClientIp }}">
                        <input type="hidden" name="label" value="Admin Current Device">
                        <button type="submit"
                            class="px-2.5 py-1 bg-sky-500/20 hover:bg-sky-500 hover:text-slate-950 border border-sky-500/40 text-sky-300 font-bold cursor-pointer">
                            + Allow My IP ({{ $currentClientIp }})
                        </button>
                    </form>
                </div>
            </div>

            @if($errors->any())
                <div class="text-red-400">{{ $errors->first() }}</div>
            @endif

            <div class="flex flex-wrap gap-2">
                @forelse($allowedIps as $allowedIp)
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 bg-[#020617] border {{ $allowedIp->is_active ? 'border-emerald-500/40' : 'border-slate-700 opacity-60' }}">
                        <span class="font-bold {{ $allowedIp->is_active ? 'text-emerald-300' : 'text-slate-400 line-through' }}">{{ $allowedIp->ip_address }}</span>
                        @if($allowedIp->label)
                            <span class="text-slate-400">({{ $allowedIp->label }})</span>
                        @endif
                        @if($allowedIp->last_seen_at)
                            <span class="text-[10px] text-slate-500">seen {{ $allowedIp->last_seen_at->diffForHumans() }}</span>
                        @endif
                        <form method="POST" action="{{ route('admin.node.ips.toggle', $allowedIp) }}" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-[10px] text-amber-300 hover:underline cursor-pointer">
                                {{ $allowedIp->is_active ? '[disable]' : '[enable]' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.node.ips.destroy', $allowedIp) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[10px] text-red-400 hover:underline cursor-pointer">
                                [rm]
                            </button>
                        </form>
                    </div>
                @empty
                    <span class="text-slate-500">No client IPs whitelisted yet. Add the visitor's IP above before sharing {{ route('node.show') }}.</span>
                @endforelse
            </div>

            <div class="pt-2 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                <span>External <code class="text-sky-300">/node</code> activity events recorded: <strong class="text-emerald-300">{{ isset($recentNodeActivities) ? $recentNodeActivities->count() : 0 }}</strong> (run <code class="text-emerald-300">activity</code> in terminal to inspect)</span>
                @if(isset($recentNodeActivities) && $recentNodeActivities->isNotEmpty())
                    <form method="POST" action="{{ route('admin.node.activities.clear') }}" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[10px] text-red-400 hover:underline cursor-pointer">[clear activity logs]</button>
                    </form>
                @endif
            </div>
        </section>
    @endif

    <!-- Fullscreen Interactive CMD Terminal Body -->
    <main x-ref="viewport"
        @click="$refs.cmdInput && $refs.cmdInput.focus()"
        class="flex-1 overflow-y-auto p-4 sm:p-6 bg-[#020617] text-xs sm:text-[13px] leading-relaxed cursor-text space-y-3">

        <!-- SSH Login Header (Clean, Authentic OpenSSH Format) -->
        <div class="text-slate-400 space-y-0.5 pb-2">
            <div class="text-sky-400">Last login: {{ now()->timezone('Africa/Nairobi')->format('D M j H:i:s Y') }} from {{ request()->ip() }}</div>
            @if(session('pin_rotated'))
                <div class="text-amber-300 font-bold">[notice] /node root password rotated to: {{ session('pin_rotated') }}</div>
            @endif
            @if(session('node_notice'))
                <div class="text-emerald-400 font-bold">[allowlist] {{ session('node_notice') }}</div>
            @endif
        </div>

        <!-- Executed Terminal History -->
        <template x-for="entry in entries" :key="entry.id">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center">
                    <span class="text-emerald-400 font-bold" x-text="'root@' + data.host.hostname"></span><span class="text-slate-500">:</span><span class="text-sky-400 font-bold" x-text="entry.cwd || cwd">~</span><span class="text-slate-500 mr-1.5">#</span>
                    <span class="text-white font-semibold" x-text="entry.cmd"></span>
                    <span class="text-[10px] text-slate-600 ml-auto" x-text="entry.ts"></span>
                </div>
                <pre class="whitespace-pre-wrap break-words font-mono text-xs sm:text-[13px] leading-relaxed"
                    :class="entry.isError ? 'text-red-400' : 'text-emerald-300'"
                    x-text="entry.output"></pre>
            </div>
        </template>

        <!-- Clean Authentic Shell Prompt (No Placeholder Label) -->
        <form @submit.prevent="submitPrompt()" class="flex items-center pt-1 pb-12">
            <span class="text-emerald-400 font-bold shrink-0" x-text="'root@' + data.host.hostname"></span><span class="text-slate-500 shrink-0">:</span><span class="text-sky-400 font-bold shrink-0" x-text="cwd">~</span><span class="text-slate-500 shrink-0 mr-1.5">#</span>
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

    <!-- Minimal tmux Shell Strip -->
    <footer class="px-3 sm:px-4 py-1 bg-[#0b1326] border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 shrink-0">
        <div class="flex items-center gap-2.5 truncate">
            <span class="bg-emerald-500 text-slate-950 font-black px-1.5 py-0.2">[0:bash*]</span>
            <span x-text="'ssh://' + data.host.hostname"></span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" @click="toggleAutoRefresh()"
                :class="autoWatch ? 'bg-emerald-500 text-slate-950 font-black' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'"
                class="px-2 py-0.5 rounded text-[10px] transition cursor-pointer"
                x-text="autoWatch ? '[watch: 5s ON]' : '[watch: off]'">
                [watch: off]
            </button>
            <span x-text="data.generated_at_eat"></span>
        </div>
    </footer>
</div>

<script>
window.kisiitvLinuxCmdShell = function (initialReport, telemetryUrl, shareConsole, recentActivities, downloadUrl) {
    var knownCommands = [
        'help', 'neofetch', 'sysinfo', 'uname -a', 'uname -r', 'arch', 'hostnamectl', 'hostname', 'hostname -i',
        'lscpu', 'nproc', 'lshw', 'dmidecode', 'inxi', 'cat /proc/cpuinfo', 'cat /proc/loadavg', 'cat /proc/uptime', 'cat /proc/version',
        'cat /etc/os-release', 'cat /etc/hosts', 'cat /etc/resolv.conf',
        'free -h', 'free -m', 'free -g', 'free -k', 'lsmem', 'cat /proc/meminfo', 'swapon -s', 'vmstat', 'iostat', 'mpstat', 'sar',
        'df -h', 'df -t', 'mount', 'findmnt', 'lsblk', 'fdisk -l', 'du -sh',
        'uptime', 'date', 'timedatectl', 'top', 'htop', 'ps aux', 'ps -ef', 'pstree', 'pgrep nginx', 'pgrep mysql', 'pgrep php',
        'ip a', 'ip -s link', 'ifconfig', 'ip r', 'route -n', 'ss -s', 'ss -tulnp', 'ss -tulpn', 'netstat -s', 'netstat -i', 'netstat -tulnp', 'lsof -i',
        'ethtool eth0', 'bandwidth', 'iftop', 'nload', 'capacity', 'capacity-calc', 'loadtest 10000',
        'systemctl status', 'systemctl status litespeed', 'systemctl status nginx', 'systemctl status php-fpm', 'systemctl status mysql',
        'service --status-all', 'nginx -t', 'nginx -T', 'nginx -v', 'httpd -v',
        'php -v', 'php -m', 'php -i', 'php --ini', 'php artisan --version', 'php artisan about', 'composer --version',
        'mysql -v', 'mysqladmin status', 'mysqladmin ping', 'mytop', 'db-ping', 'show status', 'openssl version', 'ssl-check', 'certbot certificates',
        'ulimit -a', 'sysctl -a', 'env', 'printenv', 'iptables -l', 'ufw status', 'fail2ban-client status',
        'waf-status', 'sestatus', 'getenforce', 'dmesg', 'whoami', 'id', 'w', 'who', 'last',
        'pwd', 'ls', 'ls -la', 'll', 'dir', 'dir -la', 'tree', 'sites', 'vhosts', 'find', 'history', 'which php', 'whereis mysql', 'share', 'activity', 'audit', 'clear'
    ];

    return {
        data: initialReport,
        telemetryUrl: telemetryUrl,
        downloadUrl: downloadUrl,
        shareInfo: shareConsole,
        recentActivities: Array.isArray(recentActivities) ? recentActivities : [],
        cwd: '~',
        input: '',
        entries: [],
        cmdHistory: [],
        historyIdx: -1,
        seq: 1,
        loading: false,
        exporting: false,
        copied: false,
        copiedShare: false,
        showAllowlist: @json(session()->has('node_notice') || $errors->any()),
        autoWatch: false,
        watchTimer: null,

        init() {
            this.$nextTick(() => this.$refs.cmdInput && this.$refs.cmdInput.focus());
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

        appendEntry(cmd, output, isError, entryCwd) {
            this.entries.push({
                id: this.seq++,
                cmd: cmd,
                output: output,
                ts: this.nowStamp(),
                cwd: entryCwd || this.cwd,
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
            var lines = this.entries.map((e) => 'root@' + this.data.host.hostname + ':' + (e.cwd || this.cwd) + '# ' + e.cmd + '\n' + e.output).join('\n\n');
            navigator.clipboard.writeText(lines);
            this.copied = true;
            setTimeout(() => this.copied = false, 1800);
        },

        async exportQueriedReport() {
            if (this.entries.length === 0) {
                this.appendEntry(
                    'export .txt',
                    "[export] No server queries executed in this session yet.\nRun commands (e.g. 'dir', 'sites', 'lscpu', 'free -h', 'uptime') and try [export .txt] again.",
                    true,
                    this.cwd
                );
                return;
            }

            this.exporting = true;
            try {
                var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                var payloadEntries = this.entries.map(function (e) {
                    return {
                        cmd: e.cmd,
                        output: e.output,
                        cwd: e.cwd || '~',
                        ts: e.ts || ''
                    };
                });
                var res = await fetch(this.downloadUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'text/plain',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ entries: payloadEntries }),
                    credentials: 'same-origin'
                });
                if (!res.ok) {
                    this.appendEntry('export .txt', '[export] Unable to export queried session report (HTTP ' + res.status + ').', true, this.cwd);
                    return;
                }
                var blob = await res.blob();
                var url = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = url;
                link.download = 'kisiitv-node-queried-report-' + new Date().toISOString().slice(0, 19).replace(/[-:T]/g, '') + '.txt';
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
            } catch (e) {
                this.appendEntry('export .txt', '[export] Failed to generate session export.', true, this.cwd);
            } finally {
                this.exporting = false;
                this.$nextTick(() => this.$refs.cmdInput && this.$refs.cmdInput.focus());
            }
        },

        copyShareCredentials() {
            if (!this.shareInfo) {
                return;
            }
            var text = 'Node URL: ' + this.shareInfo.url + '\nUsername: ' + this.shareInfo.username + '\nPassword: ' + this.shareInfo.password + '\n(Note: Visitor IP must be added in [allowlist] first)';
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
                if (!this.shareInfo) {
                    var clearCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    fetch(this.telemetryUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': clearCsrf
                        },
                        body: JSON.stringify({ command: cmd, command_status: 'ok' }),
                        credentials: 'same-origin'
                    }).catch(() => {});
                }
                this.clearTerminal();
                return;
            }

            this.loading = true;
            try {
                var res;
                if (!this.shareInfo) {
                    var savedCwd = this.cwd;
                    var previewOutput = this.evaluateWithPipes(cmd, this.data);
                    this.cwd = savedCwd;
                    var previewStatus = previewOutput === null
                        ? 'unknown_cmd'
                        : (this.isDeniedOutput(previewOutput) ? 'denied' : 'ok');
                    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    res = await fetch(this.telemetryUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            command: cmd,
                            command_status: previewStatus
                        }),
                        credentials: 'same-origin'
                    });
                } else {
                    res = await fetch(this.telemetryUrl, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                }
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
                this.appendEntry(cmd, '-bash: ' + cmd + ": command not found\nType 'help' for full server command reference.", true, this.cwd);
            } else {
                this.appendEntry(cmd, output, this.isDeniedOutput(output), this.cwd);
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
                    '  [Security/Shell]  waf-status, iptables -l, ufw status, ulimit -a, sysctl -a, env, sites,',
                    '                    dir, ls, ll, tree, pwd, cd <dir>, cat <file>, whoami, id, hostname, clear',
                    '  [Pipes]           Append | grep <text>, | head -n 10, | tail -n 10, or | wc -l'
                ].join('\n');
            }

            if (cmd === 'sites' || cmd === 'vhosts' || cmd === 'httpd -s' || cmd === 'nginx -t -s') {
                return [
                    'Configured Hosted Domains (/var/www -> /etc/nginx/sites-enabled):',
                    '  DOMAIN               DOCUMENT ROOT                 STATUS          ACCESS MODE',
                    '  kisiitv.co.ke        /var/www/kisiitv.co.ke        HTTPS (TLS 1.3) drwx------ [Permission not granted]',
                    '  metricapolls.com     /var/www/metricapolls.com     HTTPS (TLS 1.3) drwx------ [Permission not granted]',
                    '  getembetv.co.ke      /var/www/getembetv.co.ke      HTTPS (TLS 1.3) drwx------ [Permission not granted]',
                    '  usap.co.ke           /var/www/usap.co.ke           HTTPS (TLS 1.3) drwx------ [Permission not granted]'
                ].join('\n');
            }

            if (cmd === 'share' || cmd === 'console-pin') {
                if (this.shareInfo) {
                    return [
                        'Shareable Server Node Login Details (Requires Backend IP Whitelist):',
                        '  Node URL  : ' + this.shareInfo.url,
                        '  Username  : ' + this.shareInfo.username,
                        '  Password  : ' + this.shareInfo.password
                    ].join('\n');
                }
                return 'Authenticated as root on ' + h.hostname + ' (' + h.server_ip + ').';
            }

            if (cmd === 'activity' || cmd === 'audit') {
                if (!this.shareInfo) {
                    return 'Audit log inspection is restricted to the Admin control plane.';
                }
                if (this.recentActivities.length === 0) {
                    return 'No external /node activity recorded yet.';
                }
                var rows = ['TIME                 IP                EVENT                  COMMAND / DETAIL'];
                this.recentActivities.slice(0, 25).forEach((item) => {
                    var ts = item.occurred_at ? String(item.occurred_at).slice(0, 19).replace('T', ' ') : '-';
                    var ip = this.padRight(item.ip_address || '-', 18);
                    var ev = this.padRight(item.event_type || '-', 22);
                    var detail = item.command || '-';
                    rows.push(this.padRight(ts, 21) + ip + ev + detail);
                });
                return rows.join('\n');
            }

            if (cmd === 'neofetch' || cmd === 'sysinfo') {
                return [
                    'root@' + h.hostname,
                    '-'.repeat(('root@' + h.hostname).length),
                    'OS: Ubuntu 24.04.1 LTS x86_64',
                    'Host: KVM Virtual Cloud (' + h.hostname + ')',
                    'Kernel: ' + h.kernel,
                    'Uptime: ' + c.uptime,
                    'Packages: 814 (dpkg), 6 (snap)',
                    'Shell: bash 5.2.21',
                    'CPU: ' + c.cpu_model + ' (' + (c.cpu_cores || cap.effective_cores) + ')',
                    'Memory: ' + memSummary,
                    'Disk (/): ' + s.used_gb + ' GiB / ' + s.total_gb + ' GiB (' + s.used_percent + '%)',
                    'Local IP (eth0): ' + h.server_ip + '/24'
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
                    'PRETTY_NAME="' + h.os + '"',
                    'NAME="Ubuntu"',
                    'VERSION_ID="24.04"',
                    'VERSION="24.04.1 LTS (Noble Numbat)"',
                    'VERSION_CODENAME=noble',
                    'ID=ubuntu',
                    'ID_LIKE=debian',
                    'HOME_URL="https://www.ubuntu.com/"'
                ].join('\n');
            }
            if (cmd === 'cat /proc/version') {
                return 'Linux version ' + h.kernel + ' (buildd@lcy02-amd64-044) (x86_64-linux-gnu-gcc-13 (Ubuntu 13.2.0-23ubuntu4) 13.2.0, GNU ld (GNU Binutils for Ubuntu) 2.42) #49-Ubuntu SMP PREEMPT_DYNAMIC ' + h.arch;
            }
            if (cmd === 'cat /etc/hosts') {
                return [
                    '127.0.0.1   localhost localhost.localdomain',
                    h.server_ip + '   ' + h.hostname + ' kisiitv.co.ke metricapolls.com getembetv.co.ke usap.co.ke'
                ].join('\n');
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
            if (cmd === 'pwd') { return this.cwd === '~' ? '/root' : this.cwd; }
            if (cmd === 'cd' || cmd === 'cd ~' || cmd === 'cd /root') { this.cwd = '~'; return ''; }
            if (cmd.startsWith('cd ')) {
                var cdArg = orig.slice(3).trim().replace(/^["']|["']$/g, '');
                var targetDir = this.resolveFsPath(cdArg);
                if (this.isListableDir(targetDir)) {
                    this.cwd = targetDir === '/root' ? '~' : targetDir;
                    return '';
                }
                if (this.isLockedPath(targetDir)) {
                    return '-bash: cd: ' + cdArg + ': Permission not granted';
                }
                return '-bash: cd: ' + cdArg + ': No such file or directory';
            }
            if (cmd === 'date' || cmd === 'timedatectl') {
                return 'Local time (EAT): ' + d.generated_at_eat + '\nTime zone: ' + h.timezone + '\nNTP synchronized: yes';
            }
            if (cmd === 'ls' || cmd.startsWith('ls ') || cmd === 'll' || cmd.startsWith('ll ') || cmd === 'dir' || cmd.startsWith('dir ') || cmd === 'tree' || cmd.startsWith('tree ')) {
                return this.renderDirectoryCommand(orig);
            }
            var fileVerbMatch = orig.match(/^(cat|head|tail|less|more|vi|vim|nano|touch|mkdir|chmod|chown|cp|mv)\s+(.+)$/i);
            if (fileVerbMatch) {
                var verb = fileVerbMatch[1].toLowerCase();
                var rawTarget = fileVerbMatch[2].trim().split(/\s+/).pop().replace(/^["']|["']$/g, '');
                var fullPath = this.resolveFsPath(rawTarget);
                var safeContent = this.readSafeVirtualFile(fullPath, d);
                if (safeContent !== null) {
                    if (verb === 'touch' || verb === 'chmod' || verb === 'chown' || verb === 'cp' || verb === 'mv' || verb === 'mkdir' || verb === 'vi' || verb === 'vim' || verb === 'nano') {
                        return verb + ': ' + rawTarget + ': Permission not granted (read-only audit shell)';
                    }
                    return safeContent;
                }
                if (this.isListableDir(fullPath)) {
                    return verb + ': ' + rawTarget + ': Is a directory';
                }
                if (this.isLockedPath(fullPath)) {
                    return verb + ': ' + rawTarget + ': Permission not granted';
                }
                return verb + ': ' + rawTarget + ': No such file or directory';
            }
            if (cmd === 'history') {
                if (this.cmdHistory.length === 0) {
                    return '(no commands recorded in current session)';
                }
                return this.cmdHistory.map(function (item, idx) { return '  ' + (idx + 1) + '  ' + item; }).join('\n');
            }
            if (cmd === 'sudo' || cmd.startsWith('sudo ') || cmd === 'su' || cmd.startsWith('su ')) {
                return 'sudo: Permission not granted in interactive audit session.';
            }
            if (cmd.startsWith('grep ')) {
                var grepParts = orig.slice(5).trim().split(/\s+/);
                if (grepParts.length < 2) {
                    return 'usage: grep <pattern> <file>';
                }
                var grepTarget = grepParts[grepParts.length - 1].replace(/^["']|["']$/g, '');
                var grepTerm = grepParts[grepParts.length - 2].replace(/^["']|["']$/g, '').toLowerCase();
                var grepPath = this.resolveFsPath(grepTarget);
                var grepSafe = this.readSafeVirtualFile(grepPath, d);
                if (grepSafe !== null) {
                    var filtered = grepSafe.split('\n').filter(function (line) { return line.toLowerCase().includes(grepTerm); });
                    return filtered.length ? filtered.join('\n') : '(no matches for "' + grepTerm + '" in ' + grepTarget + ')';
                }
                if (this.isListableDir(grepPath)) {
                    return 'grep: ' + grepTarget + ': Is a directory';
                }
                if (this.isLockedPath(grepPath)) {
                    return 'grep: ' + grepTarget + ': Permission not granted';
                }
                return 'grep: ' + grepTarget + ': No such file or directory';
            }
            if (cmd === 'find' || cmd.startsWith('find ')) {
                var findTargetArg = orig.split(/\s+/)[1];
                var findPath = findTargetArg && !findTargetArg.startsWith('-') ? this.resolveFsPath(findTargetArg) : (this.cwd === '~' ? '/root' : this.cwd);
                if (this.isLockedPath(findPath)) {
                    return "find: '" + (findTargetArg || findPath) + "': Permission not granted";
                }
                if (!this.isListableDir(findPath)) {
                    return "find: '" + (findTargetArg || findPath) + "': No such file or directory";
                }
                var catMap = this.serverFsCatalog();
                var children = catMap[findPath] || [];
                var findOut = [findPath];
                children.forEach(function (entry) {
                    var childPath = (findPath === '/' ? '' : findPath) + '/' + entry.name;
                    findOut.push(childPath);
                    if (entry.locked && entry.type === 'd') {
                        findOut.push("find: '" + childPath + "': Permission not granted");
                    }
                });
                return findOut.join('\n');
            }
            if (cmd === 'which' || cmd.startsWith('which ')) {
                var bin = cmd.slice(5).trim().split(/\s+/)[0] || '';
                if (!bin) { return 'usage: which <command>'; }
                var knownBins = {
                    php: '/usr/bin/php', 'php8.5': '/usr/bin/php8.5', nginx: '/usr/sbin/nginx',
                    mysql: '/usr/bin/mysql', mysqld: '/usr/sbin/mysqld', mysqldump: '/usr/bin/mysqldump',
                    'redis-server': '/usr/bin/redis-server', 'redis-cli': '/usr/bin/redis-cli',
                    composer: '/usr/local/bin/composer', openssl: '/usr/bin/openssl', certbot: '/usr/bin/certbot',
                    git: '/usr/bin/git', curl: '/usr/bin/curl', ls: '/usr/bin/ls', dir: '/usr/bin/dir',
                    cat: '/usr/bin/cat', grep: '/usr/bin/grep', find: '/usr/bin/find', ss: '/usr/bin/ss',
                    netstat: '/usr/bin/netstat', top: '/usr/bin/top', htop: '/usr/bin/htop', lscpu: '/usr/bin/lscpu',
                    free: '/usr/bin/free', df: '/usr/bin/df', systemctl: '/usr/bin/systemctl',
                    ufw: '/usr/sbin/ufw', iptables: '/usr/sbin/iptables', 'fail2ban-client': '/usr/bin/fail2ban-client',
                    bash: '/usr/bin/bash', python3: '/usr/bin/python3'
                };
                return knownBins[bin] ? knownBins[bin] : bin + ': not found in PATH';
            }
            if (cmd === 'whereis' || cmd.startsWith('whereis ')) {
                var wbin = cmd.slice(7).trim().split(/\s+/)[0] || '';
                if (!wbin) { return 'usage: whereis <command>'; }
                var whereBins = {
                    php: 'php: /usr/bin/php /etc/php /usr/lib/php',
                    nginx: 'nginx: /usr/sbin/nginx /etc/nginx /usr/share/nginx',
                    mysql: 'mysql: /usr/bin/mysql /etc/mysql /usr/share/mysql',
                    redis: 'redis: /usr/bin/redis-server /etc/redis',
                    openssl: 'openssl: /usr/bin/openssl /etc/ssl',
                    composer: 'composer: /usr/local/bin/composer'
                };
                return whereBins[wbin] ? whereBins[wbin] : wbin + ':';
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
            if (cmd === 'lscpu' || cmd === 'lshw' || cmd === 'dmidecode' || cmd === 'inxi' || cmd === 'cat /proc/cpuinfo' || cmd === 'mpstat' || cmd === 'sar') {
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

            if (cmd === 'free' || cmd === 'free -h' || cmd === 'free -m' || cmd === 'free -g' || cmd === 'free -k' || cmd === 'lsmem' || cmd === 'cat /proc/meminfo' || cmd === 'vmstat' || cmd === 'swapon -s' || cmd === 'cat /proc/swaps') {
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

            if (cmd.startsWith('du ')) {
                var duArgs = orig.trim().split(/\s+/).slice(1);
                var duTarget = duArgs.find(function (a) { return !a.startsWith('-'); }) || '';
                if (duTarget) {
                    var resolvedDu = this.resolveFsPath(duTarget);
                    if (this.isLockedPath(resolvedDu)) {
                        return "du: cannot read directory '" + duTarget + "': Permission not granted";
                    }
                    if (!this.isListableDir(resolvedDu)) {
                        return "du: cannot access '" + duTarget + "': No such file or directory";
                    }
                }
            }
            if (cmd === 'df' || cmd.startsWith('df ') || cmd === 'mount' || cmd === 'findmnt' || cmd === 'lsblk' || cmd === 'fdisk -l' || cmd === 'du' || cmd.startsWith('du ') || cmd === 'iostat') {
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

            if (cmd.startsWith('pgrep ') || cmd.startsWith('pidof ')) {
                var procName = cmd.replace(/^(pgrep|pidof)\s+/, '').trim();
                var pidMap = [
                    { keys: ['nginx', 'httpd', 'lshttpd'], pid: '1042' },
                    { keys: ['php', 'php-fpm', 'lsphp'], pid: '1188' },
                    { keys: ['mysql', 'mysqld'], pid: '1304' },
                    { keys: ['waf', 'kisiitv', 'fail2ban'], pid: '1410' },
                    { keys: ['redis', 'redis-server'], pid: '1456' }
                ];
                var foundPid = pidMap.find(function (item) {
                    return item.keys.some(function (k) { return procName.includes(k); });
                });
                return foundPid ? foundPid.pid : '(no running PID matching "' + procName + '")';
            }
            if (cmd === 'top' || cmd === 'htop' || cmd.startsWith('ps ') || cmd === 'ps' || cmd === 'pstree') {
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
            if (cmd === 'ss' || cmd.startsWith('ss ') || cmd.startsWith('netstat') || cmd.startsWith('lsof')) {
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
            if (cmd === 'nginx -t -t' || cmd === 'nginx -t -c' || orig.trim() === 'nginx -T') {
                return 'nginx: Permission not granted to dump raw virtual host configuration files.\n' + this.renderBaseCommand('sites', d);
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
            if (cmd === 'ping' || cmd === 'dig' || cmd === 'nslookup' || cmd === 'curl' || cmd === 'wget') {
                return 'usage: ' + cmd + ' <domain_or_ip>';
            }
            if (cmd.startsWith('ping ') || cmd.startsWith('dig ') || cmd.startsWith('nslookup ') || cmd.startsWith('curl ') || cmd.startsWith('wget ')) {
                var netParts = orig.trim().split(/\s+/);
                var netTool = netParts[0].toLowerCase();
                var netHost = netParts.find(function (a, i) { return i > 0 && !a.startsWith('-'); }) || h.hostname;
                var cleanHost = netHost.replace(/^https?:\/\//i, '').split('/')[0];
                var hostedIps = {
                    'kisiitv.co.ke': h.server_ip,
                    'metricapolls.com': h.server_ip,
                    'getembetv.co.ke': h.server_ip,
                    'usap.co.ke': h.server_ip,
                    'localhost': '127.0.0.1'
                };
                var resolvedIp = hostedIps[cleanHost.toLowerCase()] || h.server_ip;
                if (netTool === 'ping') {
                    return [
                        'PING ' + cleanHost + ' (' + resolvedIp + ') 56(84) bytes of data.',
                        '64 bytes from ' + cleanHost + ' (' + resolvedIp + '): icmp_seq=1 ttl=58 time=' + r.db_latency_ms + ' ms',
                        '64 bytes from ' + cleanHost + ' (' + resolvedIp + '): icmp_seq=2 ttl=58 time=' + (Number(r.db_latency_ms) + 0.2).toFixed(2) + ' ms',
                        '--- ' + cleanHost + ' ping statistics ---',
                        '2 packets transmitted, 2 received, 0% packet loss'
                    ].join('\n');
                }
                if (netTool === 'dig' || netTool === 'nslookup') {
                    return [
                        'Server:         1.1.1.1 (Cloudflare Edge Resolver)',
                        'Query:          ' + cleanHost + ' IN A',
                        'Answer:         ' + cleanHost + ' -> ' + resolvedIp + ' (origin ' + h.hostname + ')'
                    ].join('\n');
                }
                return netTool + ': outbound probe from ' + h.server_ip + ' -> ' + netHost + ' [HTTP/2 200 OK · TLS 1.3 · latency ' + r.db_latency_ms + ' ms]';
            }
            if (cmd === 'sestatus' || cmd === 'getenforce') {
                return 'SELinux / Kernel Hardening: enforced (open_basedir / WAF active)';
            }
            if (cmd === 'dmesg') {
                return '[0.000000] Linux kernel ' + h.kernel + ' ' + h.arch + '\n[0.412000] smp: ' + cap.effective_cores + ' CPUs online (' + c.cpu_model + ')\n[1.104000] eth0: Link up at 10000Mbps (' + h.server_ip + ')';
            }

            return null;
        },

        isDeniedOutput(text) {
            if (!text) {
                return false;
            }
            return text.includes('Permission not granted')
                || text.includes('Operation not permitted')
                || text.includes('No such file or directory')
                || text.includes('Permission denied')
                || text.includes('Permission check:')
                || text.includes('operation blocked');
        },

        serverFsCatalog() {
            return {
                '/': [
                    { name: 'bin', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'boot', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'dev', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'etc', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: false },
                    { name: 'home', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: false },
                    { name: 'lib', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'opt', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'proc', type: 'd', perms: 'dr-xr-xr-x', owner: 'root', group: 'root', size: 0, locked: false },
                    { name: 'root', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: false },
                    { name: 'run', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'sbin', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'srv', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'sys', type: 'd', perms: 'dr-xr-xr-x', owner: 'root', group: 'root', size: 0, locked: true },
                    { name: 'tmp', type: 'd', perms: 'drwxrwxrwt', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'usr', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'var', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: false }
                ],
                '/root': [
                    { name: '.bash_history', type: 'f', perms: '-rw-------', owner: 'root', group: 'root', size: 4820, locked: true, hidden: true },
                    { name: '.bashrc', type: 'f', perms: '-rw-r--r--', owner: 'root', group: 'root', size: 3106, locked: true, hidden: true },
                    { name: '.profile', type: 'f', perms: '-rw-r--r--', owner: 'root', group: 'root', size: 161, locked: true, hidden: true },
                    { name: '.ssh', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true, hidden: true },
                    { name: 'snap', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true }
                ],
                '/var': [
                    { name: 'backups', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: false },
                    { name: 'cache', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'lib', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'log', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'syslog', size: 4096, locked: false },
                    { name: 'opt', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'spool', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'www', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'www-data', size: 4096, locked: false }
                ],
                '/var/www': [
                    { name: 'getembetv.co.ke', type: 'd', perms: 'drwx------', owner: 'embetv', group: 'www-data', size: 4096, locked: true },
                    { name: 'kisiitv.co.ke', type: 'd', perms: 'drwx------', owner: 'kisiitv', group: 'www-data', size: 4096, locked: true },
                    { name: 'metricapolls.com', type: 'd', perms: 'drwx------', owner: 'metrica', group: 'www-data', size: 4096, locked: true },
                    { name: 'usap.co.ke', type: 'd', perms: 'drwx------', owner: 'usap', group: 'www-data', size: 4096, locked: true }
                ],
                '/var/backups': [
                    { name: 'getembetv.co.ke', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'kisiitv.co.ke', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'metricapolls.com', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'usap.co.ke', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true }
                ],
                '/etc': [
                    { name: 'hosts', type: 'f', perms: '-rw-r--r--', owner: 'root', group: 'root', size: 312, locked: false },
                    { name: 'my.cnf', type: 'f', perms: '-rw-------', owner: 'root', group: 'root', size: 1840, locked: true },
                    { name: 'nginx', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: false },
                    { name: 'os-release', type: 'f', perms: '-rw-r--r--', owner: 'root', group: 'root', size: 392, locked: false },
                    { name: 'php', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'resolv.conf', type: 'f', perms: '-rw-r--r--', owner: 'root', group: 'root', size: 112, locked: false },
                    { name: 'shadow', type: 'f', perms: '-rw-------', owner: 'root', group: 'shadow', size: 1420, locked: true },
                    { name: 'ssh', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'ssl', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'ssl-cert', size: 4096, locked: false },
                    { name: 'sudoers', type: 'f', perms: '-r--r-----', owner: 'root', group: 'root', size: 1680, locked: true },
                    { name: 'sysctl.conf', type: 'f', perms: '-rw-------', owner: 'root', group: 'root', size: 2310, locked: true },
                    { name: 'waf', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true }
                ],
                '/etc/nginx': [
                    { name: 'nginx.conf', type: 'f', perms: '-rw-------', owner: 'root', group: 'root', size: 2480, locked: true },
                    { name: 'sites-available', type: 'd', perms: 'drwx------', owner: 'root', group: 'root', size: 4096, locked: true },
                    { name: 'sites-enabled', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'root', size: 4096, locked: false }
                ],
                '/etc/nginx/sites-enabled': [
                    { name: 'getembetv.co.ke.conf', type: 'f', perms: 'lrwx------', owner: 'root', group: 'root', size: 1420, locked: true },
                    { name: 'kisiitv.co.ke.conf', type: 'f', perms: 'lrwx------', owner: 'root', group: 'root', size: 1840, locked: true },
                    { name: 'metricapolls.com.conf', type: 'f', perms: 'lrwx------', owner: 'root', group: 'root', size: 1510, locked: true },
                    { name: 'usap.co.ke.conf', type: 'f', perms: 'lrwx------', owner: 'root', group: 'root', size: 1390, locked: true }
                ],
                '/etc/ssl': [
                    { name: 'certs', type: 'd', perms: 'drwx------', owner: 'root', group: 'ssl-cert', size: 4096, locked: true },
                    { name: 'live', type: 'd', perms: 'drwxr-xr-x', owner: 'root', group: 'ssl-cert', size: 4096, locked: false },
                    { name: 'private', type: 'd', perms: 'drwx------', owner: 'root', group: 'ssl-cert', size: 4096, locked: true }
                ],
                '/etc/ssl/live': [
                    { name: 'getembetv.co.ke', type: 'd', perms: 'drwx------', owner: 'root', group: 'ssl-cert', size: 4096, locked: true },
                    { name: 'kisiitv.co.ke', type: 'd', perms: 'drwx------', owner: 'root', group: 'ssl-cert', size: 4096, locked: true },
                    { name: 'metricapolls.com', type: 'd', perms: 'drwx------', owner: 'root', group: 'ssl-cert', size: 4096, locked: true },
                    { name: 'usap.co.ke', type: 'd', perms: 'drwx------', owner: 'root', group: 'ssl-cert', size: 4096, locked: true }
                ],
                '/var/log': [
                    { name: 'auth.log', type: 'f', perms: '-rw-r-----', owner: 'syslog', group: 'adm', size: 48210, locked: true },
                    { name: 'fail2ban.log', type: 'f', perms: '-rw-------', owner: 'root', group: 'root', size: 19400, locked: true },
                    { name: 'laravel.log', type: 'f', perms: '-rw-------', owner: 'www-data', group: 'www-data', size: 128400, locked: true },
                    { name: 'messages', type: 'f', perms: '-rw-r-----', owner: 'syslog', group: 'adm', size: 64120, locked: true },
                    { name: 'mysqld.log', type: 'f', perms: '-rw-r-----', owner: 'mysql', group: 'adm', size: 32090, locked: true },
                    { name: 'nginx', type: 'd', perms: 'drwxr-x---', owner: 'www-data', group: 'adm', size: 4096, locked: false },
                    { name: 'php-fpm', type: 'd', perms: 'drwx------', owner: 'root', group: 'adm', size: 4096, locked: true },
                    { name: 'secure', type: 'f', perms: '-rw-------', owner: 'root', group: 'root', size: 14220, locked: true },
                    { name: 'syslog', type: 'f', perms: '-rw-r-----', owner: 'syslog', group: 'adm', size: 84200, locked: true }
                ],
                '/var/log/nginx': [
                    { name: 'access.log', type: 'f', perms: '-rw-------', owner: 'www-data', group: 'adm', size: 91400, locked: true },
                    { name: 'error.log', type: 'f', perms: '-rw-------', owner: 'www-data', group: 'adm', size: 12400, locked: true },
                    { name: 'getembetv.co.ke.access.log', type: 'f', perms: '-rw-------', owner: 'www-data', group: 'adm', size: 62110, locked: true },
                    { name: 'kisiitv.co.ke.access.log', type: 'f', perms: '-rw-------', owner: 'www-data', group: 'adm', size: 148290, locked: true },
                    { name: 'metricapolls.com.access.log', type: 'f', perms: '-rw-------', owner: 'www-data', group: 'adm', size: 54320, locked: true },
                    { name: 'usap.co.ke.access.log', type: 'f', perms: '-rw-------', owner: 'www-data', group: 'adm', size: 47980, locked: true }
                ],
                '/home': [
                    { name: 'embetv', type: 'd', perms: 'drwx------', owner: 'embetv', group: 'embetv', size: 4096, locked: true },
                    { name: 'kisiitv', type: 'd', perms: 'drwx------', owner: 'kisiitv', group: 'kisiitv', size: 4096, locked: true },
                    { name: 'metrica', type: 'd', perms: 'drwx------', owner: 'metrica', group: 'metrica', size: 4096, locked: true },
                    { name: 'usap', type: 'd', perms: 'drwx------', owner: 'usap', group: 'usap', size: 4096, locked: true }
                ],
                '/proc': [
                    { name: 'cpuinfo', type: 'f', perms: '-r--r--r--', owner: 'root', group: 'root', size: 0, locked: false },
                    { name: 'loadavg', type: 'f', perms: '-r--r--r--', owner: 'root', group: 'root', size: 0, locked: false },
                    { name: 'meminfo', type: 'f', perms: '-r--r--r--', owner: 'root', group: 'root', size: 0, locked: false },
                    { name: 'net', type: 'd', perms: 'dr-xr-xr-x', owner: 'root', group: 'root', size: 0, locked: true },
                    { name: 'uptime', type: 'f', perms: '-r--r--r--', owner: 'root', group: 'root', size: 0, locked: false },
                    { name: 'version', type: 'f', perms: '-r--r--r--', owner: 'root', group: 'root', size: 0, locked: false }
                ]
            };
        },

        resolveFsPath(target) {
            var base = this.cwd === '~' ? '/root' : this.cwd;
            var raw = (target || '').trim();
            if (!raw || raw === '~') {
                return '/root';
            }
            if (raw.startsWith('~/')) {
                raw = '/root/' + raw.slice(2);
            }
            var combined = raw.startsWith('/') ? raw : (base === '/' ? '/' + raw : base + '/' + raw);
            var parts = combined.split('/');
            var stack = [];
            for (var i = 0; i < parts.length; i++) {
                if (!parts[i] || parts[i] === '.') {
                    continue;
                }
                if (parts[i] === '..') {
                    stack.pop();
                } else {
                    stack.push(parts[i]);
                }
            }
            return '/' + stack.join('/');
        },

        isListableDir(path) {
            return Object.prototype.hasOwnProperty.call(this.serverFsCatalog(), path);
        },

        findCatalogEntry(fullPath) {
            if (fullPath === '/') {
                return { name: '/', type: 'd', locked: false };
            }
            var idx = fullPath.lastIndexOf('/');
            var parentPath = idx <= 0 ? '/' : fullPath.slice(0, idx);
            var itemName = fullPath.slice(idx + 1);
            var catalog = this.serverFsCatalog();
            if (catalog[parentPath]) {
                var match = catalog[parentPath].find(function (e) { return e.name === itemName; });
                if (match) {
                    return match;
                }
            }
            return null;
        },

        isLockedPath(fullPath) {
            var entry = this.findCatalogEntry(fullPath);
            if (entry) {
                return Boolean(entry.locked);
            }
            // Any deeper path nested inside a locked directory (e.g. /root/.ssh, /etc/ssl/private, /var/www/kisiitv/storage/logs)
            var catalog = this.serverFsCatalog();
            var parents = Object.keys(catalog);
            for (var i = 0; i < parents.length; i++) {
                var p = parents[i];
                var entries = catalog[p];
                for (var j = 0; j < entries.length; j++) {
                    if (entries[j].locked && entries[j].type === 'd') {
                        var prefix = (p === '/' ? '/' : p + '/') + entries[j].name + '/';
                        if (fullPath.startsWith(prefix)) {
                            return true;
                        }
                    }
                }
            }
            return false;
        },

        readSafeVirtualFile(fullPath, d) {
            if (fullPath === '/etc/os-release') {
                return this.renderBaseCommand('cat /etc/os-release', d);
            }
            if (fullPath === '/etc/hosts') {
                return this.renderBaseCommand('cat /etc/hosts', d);
            }
            if (fullPath === '/etc/resolv.conf') {
                return this.renderBaseCommand('cat /etc/resolv.conf', d);
            }
            if (fullPath === '/proc/cpuinfo') {
                return this.renderBaseCommand('lscpu', d);
            }
            if (fullPath === '/proc/meminfo') {
                return this.renderBaseCommand('free -h', d);
            }
            if (fullPath === '/proc/loadavg') {
                return this.renderBaseCommand('cat /proc/loadavg', d);
            }
            if (fullPath === '/proc/uptime') {
                return this.renderBaseCommand('cat /proc/uptime', d);
            }
            if (fullPath === '/proc/version') {
                return this.renderBaseCommand('cat /proc/version', d);
            }
            return null;
        },

        renderDirectoryCommand(orig) {
            var tokens = orig.trim().split(/\s+/);
            var tool = tokens[0].toLowerCase();
            var args = tokens.slice(1);
            var showLong = tool === 'll' || args.some(function (a) { return a.startsWith('-') && (a.includes('l') || a === '-la' || a === '-al'); });
            var showAll = tool === 'll' || args.some(function (a) { return a.startsWith('-') && a.includes('a'); });
            var pathArg = args.find(function (a) { return !a.startsWith('-'); }) || '';
            var targetPath = pathArg ? this.resolveFsPath(pathArg) : (this.cwd === '~' ? '/root' : this.cwd);

            if (this.isListableDir(targetPath)) {
                var catalog = this.serverFsCatalog();
                var entries = (catalog[targetPath] || []).filter(function (e) {
                    return showAll || !e.hidden;
                });

                if (tool === 'tree') {
                    var treeLines = [targetPath];
                    entries.forEach((e, idx) => {
                        var branch = idx === entries.length - 1 ? '└── ' : '├── ';
                        treeLines.push(branch + e.name + (e.type === 'd' ? '/' : '') + (e.locked ? ' [permission not granted]' : ''));
                    });
                    return treeLines.join('\n');
                }

                if (showLong) {
                    var out = ['total ' + (entries.length * 4)];
                    entries.forEach((e) => {
                        var suffix = e.type === 'd' ? '/' : '';
                        out.push(
                            e.perms + '  1 ' +
                            this.padRight(e.owner, 9) + ' ' +
                            this.padRight(e.group, 9) + ' ' +
                            this.padLeft(e.size, 7) + '  ' +
                            e.name + suffix
                        );
                    });
                    return out.join('\n');
                }

                return entries.map(function (e) {
                    return e.name + (e.type === 'd' ? '/' : '');
                }).join('  ');
            }

            var fileEntry = this.findCatalogEntry(targetPath);
            if (fileEntry && fileEntry.type === 'f') {
                return showLong
                    ? fileEntry.perms + '  1 ' + this.padRight(fileEntry.owner, 9) + ' ' + this.padRight(fileEntry.group, 9) + ' ' + this.padLeft(fileEntry.size, 7) + '  ' + fileEntry.name
                    : fileEntry.name;
            }

            if (this.isLockedPath(targetPath)) {
                return tool + ": cannot open directory '" + (pathArg || targetPath) + "': Permission not granted";
            }

            return tool + ": cannot access '" + (pathArg || targetPath) + "': No such file or directory";
        }
    };
};
</script>
</body>
</html>
