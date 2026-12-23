<?php

namespace App\Models;

use Ds\Notification\Models\NotificationGroup;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GroupWa extends NotificationGroup
{
    use HasFactory;

    public function generateMessage($isIn, $title, $kasPpn, $uraian, $nominal, $rekening, $additionalMessage = null)
    {

        $lineHeading = $isIn == 1 ? "🔵🔵🔵🔵🔵🔵🔵🔵🔵\n" : "🔴🔴🔴🔴🔴🔴🔴🔴🔴\n";

        $kasBesar = new KasBesar();

        $kasPpnP = [
            'saldo' => $kasBesar->saldoTerakhir(1),
            'modal_investor' => $kasBesar->modalInvestorTerakhir(1),
        ];

        $kasNonPpn = [
            'saldo' => $kasBesar->saldoTerakhir(0),
            'modal_investor' => $kasBesar->modalInvestorTerakhir(0),
        ];

        $sisaSaldo = '';

        if ($kasPpn == 1) {
            $sisaSaldo .= "Sisa Saldo Kas Besar PPN: \n".
                        "Rp. ".number_format($kasPpnP['saldo'], 0, ',', '.')."\n\n".
                    "Total Modal Investor PPN: \n".
                    "Rp. ".number_format($kasPpnP['modal_investor'], 0, ',', '.')."\n\n";
        } else {
            $sisaSaldo .= "Sisa Saldo Kas Besar Non PPN: \n".
                        "Rp. ".number_format($kasNonPpn['saldo'], 0, ',', '.')."\n\n".
                        "Total Modal Investor Non PPN: \n".
                        "Rp. ".number_format($kasNonPpn['modal_investor'], 0, ',', '.')."\n\n";
        }

        $pesan =   $lineHeading.
                    "*".$title."*\n".
                    $lineHeading."\n".
                    "Uraian : ".$uraian."\n".
                    "Nilai :  *Rp. ".number_format($nominal, 0, ',', '.')."*\n\n".
                    "Ditransfer ke rek:\n\n".
                    "Bank      : ".$rekening['bank']."\n".
                    "Nama    : ".$rekening['nama_rek']."\n".
                    "No. Rek : ".$rekening['no_rek']."\n\n".
                    "==========================\n".
                    $sisaSaldo.
                    $additionalMessage.
                    "Terima kasih 🙏🙏🙏\n";

        return $pesan;

    }
}
