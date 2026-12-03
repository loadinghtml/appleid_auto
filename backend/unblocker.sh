#!/bin/bash
set -Eeuo pipefail

VERSION="11.45.15"
BACKEND_IMAGE="loadinghtml/appleauto_backend:latest"
WEBDRIVER_IMAGE="selenium/standalone-chrome"
managed_names=()
backup_names=()
previous_running=()
committed=false
docker_installer=""

fail() {
    printf '错误 | Error: %s\n' "$1" >&2
    exit 1
}

container_exists() {
    docker container inspect "$1" >/dev/null 2>&1
}

finish() {
    local result=$? i name backup
    trap - EXIT
    if [[ "$committed" != true && ${#managed_names[@]} -gt 0 ]]; then
        printf '安装未完成，正在恢复原容器 | Restoring previous containers\n' >&2
        for ((i=${#managed_names[@]}-1; i>=0; i--)); do
            name=${managed_names[$i]}
            backup=${backup_names[$i]}
            if container_exists "$name"; then
                docker rm -f "$name" >/dev/null || printf '无法移除新容器 | Cannot remove: %s\n' "$name" >&2
            fi
            if [[ -n "$backup" ]] && container_exists "$backup"; then
                if docker rename "$backup" "$name"; then
                    if [[ "${previous_running[$i]}" == true ]]; then
                        docker start "$name" >/dev/null || printf '请手动启动 | Please start: %s\n' "$name" >&2
                    fi
                else
                    printf '原容器保留在 | Previous container retained as: %s\n' "$backup" >&2
                fi
            fi
        done
    fi
    if [[ -n "$docker_installer" ]]; then rm -f -- "$docker_installer"; fi
    if [[ $result -ne 0 ]]; then
        printf '安装失败，请检查上方错误 | Installation failed; check the errors above\n' >&2
    fi
    exit "$result"
}
trap finish EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

read_value() {
    printf '%s\n' "$1"
    IFS= read -r "$2" || fail '输入已结束 | Input ended unexpectedly'
}

replace_container() {
    local name=$1 backup="" running=false state restarts i
    shift
    if container_exists "$name"; then
        running=$(docker inspect -f '{{.State.Running}}' "$name")
        backup="${name}_backup_$(date +%s)_$$"
        docker rename "$name" "$backup"
    fi
    managed_names+=("$name")
    backup_names+=("$backup")
    previous_running+=("$running")
    if [[ "$running" == true ]]; then docker stop "$backup" >/dev/null; fi
    docker run -d --name "$name" "$@"
    # Catch an immediate crash/restart before discarding the previous container.
    for ((i=0; i<3; i++)); do
        sleep 1
        state=$(docker inspect -f '{{.State.Running}}' "$name")
        restarts=$(docker inspect -f '{{.RestartCount}}' "$name")
        [[ "$state" == true && "$restarts" == 0 ]] || fail "容器启动异常 | Container failed to start: $name; docker logs $name"
    done
}

printf 'AppleAuto %s\n' "$VERSION"
printf '请选择语言 | Select language\n1.简体中文\n2.English\n3.Vietnamese\n'
IFS= read -r language || fail '输入已结束 | Input ended unexpectedly'
[[ "$language" =~ ^[123]$ ]] || fail '语言必须为 1、2 或 3 | Language must be 1, 2 or 3'

if [[ "$language" == 1 ]]; then
    read_value '请输入 API URL（管理站点 http[s]://域名）' api_url
    read_value '请输入 API Key' api_key
    read_value '是否启用自动更新？(y/n，默认 n)' auto_update
    read_value '请输入任务同步周期（分钟，默认 15）' sync_time
    read_value '是否部署 Selenium Docker 容器？(y/n，默认 n)' run_webdriver
else
    read_value 'Enter API URL (http[s]://your-management-site)' api_url
    read_value 'Enter API Key' api_key
    read_value 'Enable auto update? (y/n, default n)' auto_update
    read_value 'Task synchronization period (minutes, default 15)' sync_time
    read_value 'Deploy Selenium Docker container? (y/n, default n)' run_webdriver
fi

[[ "$api_url" =~ ^https?://[^/?#[:space:]]+(/[^?#[:space:]]*)?$ ]] || fail 'API URL 格式无效 | Invalid API URL'
while [[ "$api_url" == */ ]]; do api_url=${api_url%/}; done
[[ -n "$api_key" ]] || fail 'API Key 不能为空 | API Key cannot be empty'
sync_time=${sync_time:-15}
[[ "$sync_time" =~ ^[1-9][0-9]*$ ]] || fail '同步周期必须为正整数 | Synchronization period must be a positive integer'
auto_update=${auto_update,,}
run_webdriver=${run_webdriver,,}
[[ "$auto_update" == y || "$auto_update" == n || -z "$auto_update" ]] || fail '自动更新请输入 y/n | Auto update must be y/n'
[[ "$run_webdriver" == y || "$run_webdriver" == n || -z "$run_webdriver" ]] || fail '部署 Selenium 请输入 y/n | Selenium selection must be y/n'
enable_auto_update=False
if [[ "$auto_update" == y ]]; then enable_auto_update=True; fi

if [[ "$run_webdriver" == y ]]; then
    read_value 'Selenium 运行端口 | Selenium port (default 4444)' webdriver_port
    read_value 'Selenium 最大会话数 | Maximum sessions (default 10)' webdriver_max_session
    webdriver_port=${webdriver_port:-4444}
    webdriver_max_session=${webdriver_max_session:-10}
    [[ "$webdriver_port" =~ ^[0-9]{1,5}$ ]] || fail '端口必须为 1—65535 | Port must be 1-65535'
    webdriver_port=$((10#$webdriver_port))
    ((webdriver_port >= 1 && webdriver_port <= 65535)) || fail '端口必须为 1—65535 | Port must be 1-65535'
    [[ "$webdriver_max_session" =~ ^[1-9][0-9]*$ ]] || fail '最大会话数必须为正整数 | Maximum sessions must be a positive integer'
fi

if ! command -v docker >/dev/null 2>&1; then
    command -v curl >/dev/null 2>&1 || fail '请先安装 curl | Install curl first'
    docker_installer=$(mktemp)
    curl -fsSL https://get.docker.com -o "$docker_installer"
    bash "$docker_installer"
    if command -v systemctl >/dev/null 2>&1; then systemctl enable --now docker; fi
fi
docker info >/dev/null 2>&1 || fail 'Docker 服务不可用或当前用户无权访问 | Docker daemon unavailable or permission denied'

# Pull every required image before touching the current containers.
docker pull "$BACKEND_IMAGE"
if [[ "$run_webdriver" == y ]]; then
    docker pull "$WEBDRIVER_IMAGE"
    replace_container webdriver \
        --log-opt max-size=1m --log-opt max-file=1 \
        --shm-size=1g --restart=always \
        -e "SE_NODE_MAX_SESSIONS=$webdriver_max_session" \
        -e SE_NODE_OVERRIDE_MAX_SESSIONS=true \
        -e SE_SESSION_RETRY_INTERVAL=1 -e SE_START_VNC=false \
        -p "$webdriver_port:4444" "$WEBDRIVER_IMAGE"
    printf 'WebDriver 容器已启动 | WebDriver container started\n'
fi

replace_container appleauto \
    --log-opt max-size=1m --log-opt max-file=2 \
    --restart=always --network=host \
    -e "API_URL=$api_url" -e "API_KEY=$api_key" \
    -e "SYNC_TIME=$sync_time" -e "AUTO_UPDATE=$enable_auto_update" \
    -e "LANG=$language" \
    -v /var/run/docker.sock:/var/run/docker.sock "$BACKEND_IMAGE"

committed=true
for backup in "${backup_names[@]}"; do
    if [[ -n "$backup" ]]; then
        docker rm "$backup" >/dev/null || printf '旧容器备份未清理 | Backup retained: %s\n' "$backup" >&2
    fi
done
printf 'AppleAuto %s 安装完成，容器已启动 | Installation completed\n' "$VERSION"
printf '停止 | Stop: docker stop appleauto\n重启 | Restart: docker restart appleauto\n日志 | Logs: docker logs appleauto\n'
