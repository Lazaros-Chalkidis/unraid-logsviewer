#!/bin/bash
# ============================================================================
# LOGS VIEWER
# Copyright (C) 2026-27 Lazaros Chalkidis
# License: GPLv3
# =========================================================================

CFG="/boot/config/plugins/logsviewer/logsviewer.cfg"
[ ! -f "$CFG" ] && exit 0

get_cfg() { grep "^$1=" "$CFG" 2>/dev/null | cut -d'"' -f2; }

own_backup() {
    local names
    [ -f "$1" ] || return 1
    names=$(unzip -Z1 "$1" 2>/dev/null) || return 1
    LC_ALL=C grep -qE '^(system|custom|scripts|docker|vms)/[^/]+\.log$' <<< "$names" &&
        ! LC_ALL=C grep -qvE '^(system|custom|scripts|docker|vms)/([^/]+\.log)?$' <<< "$names"
}

fail() {
    logger -t logsviewer "backup not written: $1"
    exit 1
}

copy_log() {
    [ -f "$1" ] || return
    if cp "$1" "$2" 2>/dev/null; then
        HAS_FILES=1
    else
        rm -f "$2"
        NOT_COPIED="${NOT_COPIED:+$NOT_COPIED, }${2#"$TMPDIR"/}"
    fi
}

ENABLED=$(get_cfg BACKUP_ENABLED)
[ "$ENABLED" != "1" ] && exit 0

CACHE=/tmp/logsviewer_cache
mkdir -m 700 "$CACHE" 2>/dev/null
if [ "$(LC_ALL=C stat -c '%F %a %u' "$CACHE" 2>/dev/null)" != "directory 700 0" ]; then
    fail "logsviewer_cache in /tmp is not a folder of root with mode 700"
fi
exec 9>"$CACHE/backup.lock"
flock -n 9 || exit 0

STORAGE=$(get_cfg BACKUP_STORAGE)
[ -z "$STORAGE" ] && exit 1
case "$STORAGE" in /mnt/user/*) ;; *) exit 1 ;; esac
case "$STORAGE/" in */../*) exit 1 ;; esac

RETENTION=$(get_cfg BACKUP_RETENTION)
case "$RETENTION" in ''|*[!0-9]*) RETENTION=3 ;; esac

INTERVAL=$(get_cfg BACKUP_INTERVAL_DAYS)
case "$INTERVAL" in [1-9]|[1-9][0-9]) ;; *) INTERVAL=1 ;; esac

BACKUP_DIR="$STORAGE"
mountpoint -q /mnt/user || exit 0
if [ ! -d "$BACKUP_DIR" ]; then
    mkdir -p "$BACKUP_DIR" || exit 1
    chmod 700 "$BACKUP_DIR"
fi

DATE=$(date +%Y-%m-%d)

if [ "$INTERVAL" -gt 1 ]; then
    for ((i = 0; i < INTERVAL; i++)); do
        own_backup "$BACKUP_DIR/$(date -u -d "$DATE -$i days" +%Y-%m-%d).zip" && exit 0
    done
fi

for d in "$BACKUP_DIR"/.staging-??????; do
    [ -d "$d" ] && [ ! -L "$d" ] && [ -f "$d/.logsviewer-staging" ] && rm -rf "$d"
done
TMPDIR=$(mktemp -d "$BACKUP_DIR/.staging-XXXXXX") || exit 1
trap 'rm -rf "$TMPDIR"' EXIT
: > "$TMPDIR/.logsviewer-staging"

HAS_FILES=0
NOT_COPIED=""

PHP=""
for p in /usr/bin/php /usr/local/bin/php /usr/local/emhttp/plugins/dynamix/scripts/php; do
    [ -x "$p" ] && PHP="$p" && break
done

SYS_LOGS=$(get_cfg BACKUP_ENABLED_SYSTEM_LOGS)
CUSTOM_LOGS=$(get_cfg BACKUP_ENABLED_CUSTOM_LOGS)

declare -A LOG_PATHS
if [ -n "$SYS_LOGS$CUSTOM_LOGS" ]; then
    while IFS= read -r -d '' key && IFS= read -r -d '' fpath; do
        LOG_PATHS["$key"]="$fpath"
    done < <("$PHP" -d display_errors=0 -r '
        require "/usr/local/emhttp/plugins/logsviewer/include/logsviewer-datepath.php";
        foreach (LV_SYSTEM_LOGS as $key => $log) echo $key . "\0" . $log[1] . "\0";
        $f = "/boot/config/plugins/logsviewer/custom-paths.json";
        if (!is_file($f)) exit(0);
        $a = @json_decode(@file_get_contents($f), true);
        if (!is_array($a)) exit(0);
        foreach ($a as $e) {
            if (!is_array($e)) continue;
            $label = (string)($e["label"] ?? "");
            $path  = lv_expand_date_path((string)($e["path"] ?? ""));
            $real  = lv_log_path_allowed($path) ? realpath($path) : false;
            if ($label === "" || $real === false) continue;
            $slug = strtolower(preg_replace("/[^a-z0-9]+/", "-", strtolower($label)));
            $slug = trim((string)$slug, "-");
            if ($slug === "") continue;
            echo "custom:" . $slug . "\0" . $real . "\0";
        }
    ' 2>/dev/null)
    [ ${#LOG_PATHS[@]} -gt 0 ] || fail "could not read the list of logs"
fi

if [ -n "$SYS_LOGS" ]; then
    mkdir -p "$TMPDIR/system"
    IFS=',' read -ra LOGS <<< "$SYS_LOGS"
    for log in "${LOGS[@]}"; do
        case "$log" in ''|*:*) continue ;; esac
        copy_log "${LOG_PATHS[$log]}" "$TMPDIR/system/${log%.log}.log"
    done
    rmdir "$TMPDIR/system" 2>/dev/null
fi

if [ -n "$CUSTOM_LOGS" ]; then
    mkdir -p "$TMPDIR/custom"
    IFS=',' read -ra CLOGS <<< "$CUSTOM_LOGS"
    for clog in "${CLOGS[@]}"; do
        case "$clog" in
            custom:*)
                copy_log "${LOG_PATHS[$clog]}" "$TMPDIR/custom/${clog#custom:}.log"
                ;;
        esac
    done
    rmdir "$TMPDIR/custom" 2>/dev/null
fi

SCRIPT_LOGS=$(get_cfg BACKUP_ENABLED_USER_SCRIPTS)
if [ -n "$SCRIPT_LOGS" ]; then
    mkdir -p "$TMPDIR/scripts"
    IFS=',' read -ra SLOGS <<< "$SCRIPT_LOGS"
    for slog in "${SLOGS[@]}"; do
        case "$slog" in
            script:*)
                folder="${slog#script:}"
                [ -z "$folder" ] && continue
                case "$folder" in *..*|*/*) continue ;; esac
                [ -f "/boot/config/plugins/user.scripts/scripts/${folder}/script" ] || continue
                fpath="/tmp/user.scripts/tmpScripts/${folder}/log.txt"
                [ -f "$fpath" ] || continue
                rpath=$(readlink -f "$fpath" 2>/dev/null)
                [ -z "$rpath" ] && continue
                case "$rpath" in /tmp/user.scripts/tmpScripts/*) ;; *) continue ;; esac
                copy_log "$rpath" "$TMPDIR/scripts/${folder}.log"
                ;;
        esac
    done
    rmdir "$TMPDIR/scripts" 2>/dev/null
fi

DOCKER_CONTAINERS=$(get_cfg BACKUP_ENABLED_DOCKER_CONTAINERS)
if [ -n "$DOCKER_CONTAINERS" ] && command -v docker &>/dev/null && timeout 10 docker version &>/dev/null; then
    mkdir -p "$TMPDIR/docker"
    IFS=',' read -ra CONTAINERS <<< "$DOCKER_CONTAINERS"
    for container in "${CONTAINERS[@]}"; do
        container=$(echo "$container" | tr -cd 'a-zA-Z0-9._-')
        case "$container" in [a-zA-Z0-9]*) ;; *) continue ;; esac
        if timeout 300 docker logs "$container" > "$TMPDIR/docker/${container}.log" 2>&1; then
            HAS_FILES=1
        else
            rm -f "$TMPDIR/docker/${container}.log"
        fi
    done
    rmdir "$TMPDIR/docker" 2>/dev/null
fi

VMS=$(get_cfg BACKUP_ENABLED_VMS)
if [ -n "$VMS" ]; then
    mkdir -p "$TMPDIR/vms"
    IFS=',' read -ra VM_LIST <<< "$VMS"
    for vm in "${VM_LIST[@]}"; do
        case "$vm" in ''|*/*) continue ;; esac
        VMLOG=$(readlink -f "/var/log/libvirt/qemu/${vm}.log" 2>/dev/null)
        case "$VMLOG" in /var/log/libvirt/qemu/*) ;; *) continue ;; esac
        copy_log "$VMLOG" "$TMPDIR/vms/${vm}.log"
    done
    rmdir "$TMPDIR/vms" 2>/dev/null
fi

if [ "$HAS_FILES" -eq 0 ]; then
    [ -z "$NOT_COPIED" ] && exit 0
    fail "could not copy $NOT_COPIED"
fi

ZIP="$BACKUP_DIR/${DATE}.zip"
NEW="$TMPDIR/.${DATE}.zip"
if [ -e "$ZIP" ]; then
    own_backup "$ZIP" || fail "${DATE}.zip in the backup folder is damaged or not a backup of this plugin"
    cp -p "$ZIP" "$NEW" 2>/dev/null || fail "could not copy ${DATE}.zip"
    [ -n "$PHP" ] && "$PHP" -r '
        $ticked = ["system" => $argv[2], "custom" => $argv[3], "scripts" => $argv[4], "docker" => $argv[5], "vms" => $argv[6]];
        $prefix = ["custom" => "custom:", "scripts" => "script:"];
        $za = class_exists("ZipArchive") ? new ZipArchive() : null;
        if (!$za || $za->open($argv[1]) !== true) exit(1);
        for ($i = 0; $i < $za->numFiles; $i++) {
            $entry = (string)$za->getNameIndex($i, ZipArchive::FL_ENC_RAW);
            if (!preg_match("#^(system|custom|scripts|docker|vms)/([^/]+)\.log$#D", $entry, $m)) continue;
            $key = $entry === "system/graphql-api.log" ? "graphql-api.log" : ($prefix[$m[1]] ?? "") . $m[2];
            if (!in_array($key, explode(",", $ticked[$m[1]]), true)) $za->deleteIndex($i);
        }
        @$za->close();
    ' -- "$NEW" "$SYS_LOGS" "$CUSTOM_LOGS" "$SCRIPT_LOGS" "$DOCKER_CONTAINERS" "$VMS" 2>/dev/null
fi

cd "$TMPDIR" || exit 1
(umask 077; zip -r "$NEW" . -x ".*" > /dev/null 2>&1) || fail "zip exited $?"
mv -f "$NEW" "$ZIP" 2>/dev/null || fail "could not put ${DATE}.zip in the backup folder"
[ -n "$NOT_COPIED" ] && logger -t logsviewer "backup written, but could not copy $NOT_COPIED"

CUTOFF=$(date -u -d "${DATE%-*}-15 -${RETENTION} months" +%Y-%m 2>/dev/null)
if [ -n "$CUTOFF" ]; then
    CUTOFF="$CUTOFF-${DATE##*-}"
    for f in "$BACKUP_DIR"/*.zip; do
        [ ! -f "$f" ] && continue
        FDATE=$(basename "$f" .zip)
        [[ "$FDATE" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]] || continue
        if [[ "$FDATE" < "$CUTOFF" ]] && own_backup "$f"; then
            rm -f "$f"
        fi
    done
fi

exit 0
