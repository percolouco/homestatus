# HomeStatus 🖥️

Dashboard temps réel de l'état du homelab.

## Stack

- **PHP 8** — lecture stats système via `/proc/*` et `shell_exec`
- **Bootstrap 5.3 Dark** — UI responsive
- **Chart.js 4** — graphiques temps réel
- **Vanilla JS** — fetch API, auto-refresh toutes les 5 secondes

## Métriques affichées

| Métrique | Source |
|----------|--------|
| Uptime serveur | `/proc/uptime` |
| Charge CPU (1/5/15 min) | `/proc/loadavg` |
| RAM utilisée / totale / disponible | `/proc/meminfo` |
| Swap utilisé / total | `/proc/meminfo` |
| Température CPU | `/sys/class/hwmon/*` ou `sensors` |
| Disques (toutes partitions) | `df -BM` |
| Hostname + modèle CPU | `/proc/cpuinfo` + `hostname` |

## Démarrage

```bash
nohup php -S 0.0.0.0:9200 -t /home/perco/projects/homestatus/ > /tmp/homestatus-php.log 2>&1 &
```

## Accès

- Local : http://localhost:9200
- Réseau : http://192.168.1.29:9200
- API JSON : http://192.168.1.29:9200/api.php

## API

`GET /api.php` — retourne un JSON avec toutes les métriques :

```json
{
  "timestamp": "2026-03-04 23:50:00",
  "hostname": "perconas",
  "uptime": { "human": "2d 14h 30m", "seconds": 222600 },
  "load": { "1min": 0.45, "5min": 0.38, "15min": 0.31 },
  "memory": { "total_mb": 16384, "used_mb": 4200, "percent": 25.6 },
  "disks": [{ "mount": "/", "size_gb": 200, "used_gb": 45, "percent": 22 }],
  "cpu": { "cores": 4, "model": "Intel..." },
  "cpu_temp": 42.5
}
```

## Projet

- Repo Gitea : http://192.168.1.29:3500/perco/homestatus
- Port : **9200**
- Créé le : 2026-03-04
