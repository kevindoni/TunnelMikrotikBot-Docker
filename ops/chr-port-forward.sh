#!/bin/bash
# Teruskan port publik tunnel (API/Winbox/Web) dan port server protokol VPN
# dari host VPS ke container MikroTik CHR. Container CHR sudah melakukan DNAT
# semua trafik eth0 ke guest RouterOS.
set -euo pipefail

# Range port akses API/Winbox/Web yang di-generate aplikasi.
TCP_RANGE_PORTS="1111:2222,3333:4444,5555:6666"
# Port server protokol VPN (PPTP, SSTP).
TCP_PROTO_PORTS="${CHR_TCP_PROTO_PORTS:-1723,4443}"
# Port server protokol VPN (L2TP, OpenVPN, WireGuard).
UDP_PROTO_PORTS="${CHR_UDP_PROTO_PORTS:-1701,1194,51820}"

CHR_IP="${CHR_IP:-$(docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}} {{end}}' mikrotik-chr 2>/dev/null | awk '{print $1}' || true)}"

if [ -z "$CHR_IP" ]; then
  echo "chr-port-forward: mikrotik-chr container is not running or has no IP" >&2
  exit 0
fi

# Helper conntrack PPTP (best effort).
modprobe nf_conntrack_pptp 2>/dev/null || true
modprobe nf_nat_pptp 2>/dev/null || true

# Hapus rule manual lama (bila ada) agar tidak dobel.
while iptables -w -t nat -D PREROUTING -i eth0 -p tcp -m multiport --dports "$TCP_RANGE_PORTS" -j DNAT --to-destination 172.16.12.8 2>/dev/null; do :; done
while iptables -w -D DOCKER-USER -d 172.16.12.8/32 -p tcp -m multiport --dports "$TCP_RANGE_PORTS" -j ACCEPT 2>/dev/null; do :; done

# DNAT: range akses tunnel + port protokol VPN + GRE (proto 47 untuk PPTP).
iptables -w -t nat -N CHR-TUNNEL-DNAT 2>/dev/null || true
iptables -w -t nat -F CHR-TUNNEL-DNAT
iptables -w -t nat -A CHR-TUNNEL-DNAT -p tcp -m multiport --dports "$TCP_RANGE_PORTS" -j DNAT --to-destination "$CHR_IP"
iptables -w -t nat -A CHR-TUNNEL-DNAT -p tcp -m multiport --dports "$TCP_PROTO_PORTS" -j DNAT --to-destination "$CHR_IP"
iptables -w -t nat -A CHR-TUNNEL-DNAT -p udp -m multiport --dports "$UDP_PROTO_PORTS" -j DNAT --to-destination "$CHR_IP"
iptables -w -t nat -A CHR-TUNNEL-DNAT -p gre -j DNAT --to-destination "$CHR_IP"
iptables -w -t nat -C PREROUTING -i eth0 -j CHR-TUNNEL-DNAT 2>/dev/null || iptables -w -t nat -A PREROUTING -i eth0 -j CHR-TUNNEL-DNAT

# Izinkan forward ke container CHR untuk port/protokol tunnel tersebut.
iptables -w -N CHR-TUNNEL-FORWARD 2>/dev/null || true
iptables -w -F CHR-TUNNEL-FORWARD
iptables -w -A CHR-TUNNEL-FORWARD -d "$CHR_IP/32" -p tcp -m multiport --dports "$TCP_RANGE_PORTS" -j ACCEPT
iptables -w -A CHR-TUNNEL-FORWARD -d "$CHR_IP/32" -p tcp -m multiport --dports "$TCP_PROTO_PORTS" -j ACCEPT
iptables -w -A CHR-TUNNEL-FORWARD -d "$CHR_IP/32" -p udp -m multiport --dports "$UDP_PROTO_PORTS" -j ACCEPT
iptables -w -A CHR-TUNNEL-FORWARD -d "$CHR_IP/32" -p gre -j ACCEPT
iptables -w -C DOCKER-USER -j CHR-TUNNEL-FORWARD 2>/dev/null || iptables -w -A DOCKER-USER -j CHR-TUNNEL-FORWARD

echo "chr-port-forward: tunnel ports -> $CHR_IP (tcp $TCP_RANGE_PORTS,$TCP_PROTO_PORTS; udp $UDP_PROTO_PORTS; gre)"
