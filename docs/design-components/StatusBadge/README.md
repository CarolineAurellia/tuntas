# StatusBadge

Badge status laporan berbentuk pill yang selalu berisi ikon dan tulisan, tidak pernah warna saja.

| Status di tampilan | Nilai database | Class | Ikon |
| --- | --- | --- | --- |
| Menunggu dicek | `menunggu` | `badge-status status-menunggu` | `ph-bold ph-clock` |
| Diverifikasi | `diverifikasi` | `badge-status status-diverifikasi` | `ph-bold ph-shield-check` |
| Diproses | `diproses` | `badge-status status-diproses` | `ph-bold ph-truck` |
| Tuntas | `tuntas` | `badge-status status-tuntas` | `ph-bold ph-check-circle` |
| Ditolak | `ditolak` | `badge-status status-ditolak` | `ph-bold ph-x-circle` |

Urutan status: Menunggu dicek → Diverifikasi → Diproses → Tuntas, atau Menunggu dicek → Ditolak.

Badge kuning mentega (`badge-status badge-butter`) hanya untuk gelar warga (misalnya "Penjaga Lingkungan") dan label "Baru". Jangan memakai kuning untuk status.
