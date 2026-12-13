<?php

require_once "functions.php";

girisKontrol();


$siparisDosyasi =
    __DIR__ . "/data/siparisler.json";

$yemekDosyasi =
    __DIR__ . "/data/yemekler.json";

$tarifDosyasi =
    __DIR__ . "/data/tarifler.json";

$malzemeDosyasi =
    __DIR__ . "/data/malzemeler.json";

$stokDosyasi =
    __DIR__ . "/data/stok.json";

$alisverisDosyasi =
    __DIR__ . "/data/alisveris.json";


$mesaj = "";
$hata = "";


$siparisler =
    jsonOku($siparisDosyasi);

$yemekler =
    jsonOku($yemekDosyasi);

$tarifler =
    jsonOku($tarifDosyasi);

$malzemeler =
    jsonOku($malzemeDosyasi);

$stoklar =
    jsonOku($stokDosyasi);



function siparisYemekBul(
    $yemekler,
    $id
) {

    foreach ($yemekler as $yemek) {

        if (
            (int)($yemek["id"] ?? 0)
            === (int)$id
        ) {

            return $yemek;
        }
    }

    return null;
}


function siparisMalzemeBul(
    $malzemeler,
    $id
) {

    foreach ($malzemeler as $malzeme) {

        if (
            (int)($malzeme["id"] ?? 0)
            === (int)$id
        ) {

            return $malzeme;
        }
    }

    return null;
}


function siparisStokIndexBul(
    $stoklar,
    $malzemeId
) {

    foreach ($stoklar as $index => $stok) {

        if (
            (int)($stok["malzeme_id"] ?? 0)
            === (int)$malzemeId
        ) {

            return $index;
        }
    }

    return null;
}


function sonrakiSiparisId(
    $liste
) {

    $id = 1;


    foreach ($liste as $kayit) {

        if (
            (int)($kayit["id"] ?? 0)
            >= $id
        ) {

            $id =
                (int)$kayit["id"] + 1;
        }
    }


    return $id;
}


function siparisGramaCevir(
    $miktar,
    $birim
) {

    $miktar =
        (float)$miktar;


    if ($birim === "kg") {

        return $miktar * 1000;
    }


    if ($birim === "g") {

        return $miktar;
    }


    return null;
}



function siparisMiktariGoster(
    $gram
) {

    $gram =
        round(
            (float)$gram,
            2
        );


    if ($gram < 0) {

        $gram = 0;
    }


    $kg =
        floor(
            $gram / 1000
        );


    $g =
        round(
            $gram -
            ($kg * 1000),
            2
        );


    $sonuc = "";


    if ($kg > 0) {

        $sonuc .=
            $kg . " kg";
    }


    if ($g > 0) {

        if ($sonuc !== "") {

            $sonuc .= " ";
        }


        $sonuc .=
            $g . " g";
    }


    if ($sonuc === "") {

        $sonuc =
            "0 g";
    }


    return $sonuc;
}




function alisverisListesineEkle(
    $dosya,
    $malzemeId,
    $ad,
    $eksikGram
) {

    if ($eksikGram <= 0) {

        return true;
    }


    $liste =
        jsonOku($dosya);


   

    foreach (
        $liste
        as &$item
    ) {

        if (
            (int)($item["malzeme_id"] ?? 0)
            === (int)$malzemeId &&
            ($item["durum"] ?? "Bekliyor")
            === "Bekliyor"
        ) {

            

            $mevcut =
                (float)(
                    $item["miktar"] ?? 0
                );


            if ($eksikGram > $mevcut) {

                $item["miktar"] =
                    $eksikGram;
            }


            $item["tarih"] =
                date("Y-m-d H:i:s");


            unset($item);


            return jsonYaz(
                $dosya,
                $liste
            );
        }
    }


    unset($item);


    $yeniId = 1;


    foreach ($liste as $item) {

        if (
            (int)($item["id"] ?? 0)
            >= $yeniId
        ) {

            $yeniId =
                (int)$item["id"] + 1;
        }
    }


    $liste[] = [

        "id" =>
            $yeniId,

        "malzeme_id" =>
            (int)$malzemeId,

        "ad" =>
            $ad,

        "miktar" =>
            $eksikGram,

        "birim" =>
            "g",

        "durum" =>
            "Bekliyor",

        "tarih" =>
            date("Y-m-d H:i:s")
    ];


    return jsonYaz(
        $dosya,
        $liste
    );
}


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "olustur"
) {

    $yemekId =
        (int)(
            $_POST["yemek_id"] ?? 0
        );


    $porsiyon =
        trim(
            $_POST["porsiyon"] ?? ""
        );


    $yemek =
        siparisYemekBul(
            $yemekler,
            $yemekId
        );



    if ($yemek === null) {

        $hata =
            "Geçerli bir yemek seçmelisiniz.";

    } elseif (
        $porsiyon === "" ||
        !is_numeric($porsiyon) ||
        (int)$porsiyon <= 0 ||
        (int)$porsiyon !=
        (float)$porsiyon
    ) {

        $hata =
            "Porsiyon sayısı 0'dan büyük tam sayı olmalıdır.";

    } else {

        $porsiyon =
            (int)$porsiyon;


        $yemekTarifleri = [];


        foreach (
            $tarifler
            as $tarif
        ) {

            if (
                (int)(
                    $tarif["yemek_id"] ?? 0
                )
                === $yemekId
            ) {

                $yemekTarifleri[] =
                    $tarif;
            }
        }


        if (
            count($yemekTarifleri)
            === 0
        ) {

            $hata =
                "Bu yemeğin henüz tarif malzemeleri oluşturulmamış.";

        } else {


            $gereksinimler = [];


            foreach (
                $yemekTarifleri
                as $tarif
            ) {

                $malzemeId =
                    (int)(
                        $tarif["malzeme_id"]
                    );


                $malzeme =
                    siparisMalzemeBul(
                        $malzemeler,
                        $malzemeId
                    );


                if ($malzeme === null) {

                    continue;
                }


                $tarifBirimi =
                    $tarif["birim"] ??
                    "g";


                $birimBasinaGram =
                    siparisGramaCevir(
                        $tarif["miktar"] ?? 0,
                        $tarifBirimi
                    );


             
                if (
                    $birimBasinaGram
                    === null
                ) {

                    $hata =
                        "Tarifte geçersiz birim bulundu.";

                    break;
                }


                $toplamGram =
                    $birimBasinaGram *
                    $porsiyon;



                if (
                    isset(
                        $gereksinimler[
                            $malzemeId
                        ]
                    )
                ) {

                    $gereksinimler[
                        $malzemeId
                    ]["miktar"] +=
                        $toplamGram;

                } else {

                    $gereksinimler[
                        $malzemeId
                    ] = [

                        "malzeme_id" =>
                            $malzemeId,

                        "ad" =>
                            $malzeme["ad"],

                        "miktar" =>
                            $toplamGram,

                        "birim" =>
                            "g"
                    ];
                }
            }


            /*
             * İlk kontrol sırasında bir hata çıktıysa
             * devam etme.
             */

            if ($hata === "") {



                $yetersizler = [];


                foreach (
                    $gereksinimler
                    as $gereksinim
                ) {

                    $stokIndex =
                        siparisStokIndexBul(
                            $stoklar,
                            $gereksinim[
                                "malzeme_id"
                            ]
                        );


                    if (
                        $stokIndex === null
                    ) {

                        $stokGram = 0;

                    } else {

                        $stok =
                            $stoklar[
                                $stokIndex
                            ];


                        $stokGram =
                            siparisGramaCevir(
                                $stok["miktar"] ?? 0,
                                $stok["birim"] ?? "g"
                            );


                        if (
                            $stokGram === null
                        ) {

                            $stokGram = 0;
                        }
                    }


                    $gerekenGram =
                        (float)$gereksinim[
                            "miktar"
                        ];


                    if (
                        $gerekenGram >
                        $stokGram
                    ) {

                        $eksikGram =
                            $gerekenGram -
                            $stokGram;


                        alisverisListesineEkle(
                            $alisverisDosyasi,
                            $gereksinim[
                                "malzeme_id"
                            ],
                            $gereksinim[
                                "ad"
                            ],
                            $eksikGram
                        );


                        $yetersizler[] =
                            $gereksinim["ad"] .
                            ": " .
                            siparisMiktariGoster(
                                $eksikGram
                            ) .
                            " eksik.";
                    }
                }

                if (
                    count($yetersizler)
                    > 0
                ) {

                    $hata =
                        "Sipariş oluşturulamadı:<br>" .
                        implode(
                            "<br>",
                            $yetersizler
                        ) .
                        "<br><br>" .
                        "Eksik miktarlar alışveriş listesine eklendi.";


                } else {

                    $eskiStoklar =
                        $stoklar;


                    foreach (
                        $gereksinimler
                        as $gereksinim
                    ) {

                        $stokIndex =
                            siparisStokIndexBul(
                                $stoklar,
                                $gereksinim[
                                    "malzeme_id"
                                ]
                            );


                        if (
                            $stokIndex === null
                        ) {

                            continue;
                        }


                        $stok =
                            $stoklar[
                                $stokIndex
                            ];


                        $stokGram =
                            siparisGramaCevir(
                                $stok[
                                    "miktar"
                                ] ?? 0,
                                $stok[
                                    "birim"
                                ] ?? "g"
                            );


                        if (
                            $stokGram === null
                        ) {

                            $stokGram = 0;
                        }


                        $kalanGram =
                            $stokGram -
                            (float)$gereksinim[
                                "miktar"
                            ];


                        if ($kalanGram < 0) {

                            $kalanGram = 0;
                        }


                        $stoklar[
                            $stokIndex
                        ]["miktar"] =
                            $kalanGram;

                        $stoklar[
                            $stokIndex
                        ]["birim"] =
                            "g";
                    }


                    $stokKaydedildi =
                        jsonYaz(
                            $stokDosyasi,
                            $stoklar
                        );


                    if (
                        !$stokKaydedildi
                    ) {

                        $hata =
                            "Sipariş oluşturulamadı. Stok güncellenemedi.";

                    } else {


                        $yeniSiparis = [

                            "id" =>
                                sonrakiSiparisId(
                                    $siparisler
                                ),

                            "yemek_id" =>
                                $yemekId,

                            "yemek_ad" =>
                                $yemek["ad"],

                            "porsiyon" =>
                                $porsiyon,

                            "tarih" =>
                                date(
                                    "Y-m-d H:i:s"
                                ),

                            "durum" =>
                                "Onaylandı",

                            "gereksinimler" =>
                                array_values(
                                    $gereksinimler
                                )
                        ];


                        $yeniSiparisler =
                            $siparisler;

                        $yeniSiparisler[] =
                            $yeniSiparis;


                        $siparisKaydedildi =
                            jsonYaz(
                                $siparisDosyasi,
                                $yeniSiparisler
                            );


                        if (
                            !$siparisKaydedildi
                        ) {

                            jsonYaz(
                                $stokDosyasi,
                                $eskiStoklar
                            );


                            $stoklar =
                                $eskiStoklar;


                            $hata =
                                "Sipariş kaydedilemedi. Stok değişikliği geri alındı.";

                        } else {

                            $siparisler =
                                $yeniSiparisler;


                            $mesaj =
                                "Sipariş başarıyla oluşturuldu ve stoktan düşüldü.";
                        }
                    }
                }
            }
        }
    }
}



if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "sil"
) {

    $id =
        (int)(
            $_POST["id"] ?? 0
        );


    $yeniListe = [];

    $bulundu = false;


    foreach (
        $siparisler
        as $siparis
    ) {

        if (
            (int)(
                $siparis["id"] ?? 0
            )
            === $id
        ) {

            $bulundu = true;

            continue;
        }


        $yeniListe[] =
            $siparis;
    }


    if (!$bulundu) {

        $hata =
            "Silinecek sipariş bulunamadı.";

    } elseif (
        jsonYaz(
            $siparisDosyasi,
            $yeniListe
        )
    ) {

        $siparisler =
            $yeniListe;

        $mesaj =
            "Sipariş silindi.";

    } else {

        $hata =
            "Sipariş silinemedi.";
    }
}

?>

<!DOCTYPE html>
<html lang="tr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Siparişler
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

</head>

<body>

<main class="container">


    <div class="page-header">

        <div>

            <h1>
                Sipariş Yönetimi
            </h1>

            <p>
                Sipariş oluşturun ve stok tüketimini yönetin.
            </p>

        </div>


        <a
            href="dashboard.php"
            class="link-button"
        >
            Ana Panele Dön
        </a>

    </div>


    <?php if ($mesaj !== ""): ?>

        <div class="message success">

            <?php
            echo htmlspecialchars(
                $mesaj
            );
            ?>

        </div>

    <?php endif; ?>


    <?php if ($hata !== ""): ?>

        <div class="message error">

            <?php
            echo $hata;
            ?>

        </div>

    <?php endif; ?>


    <?php if (
        count($yemekler) === 0
    ): ?>

        <section class="card">

            <h2>
                Sipariş Oluşturulamıyor
            </h2>

            <p>
                Önce bir yemek eklemelisiniz.
            </p>

            <a href="yemekler.php">
                Yemeklere Git
            </a>

        </section>


    <?php elseif (
        count($tarifler) === 0
    ): ?>

        <section class="card">

            <h2>
                Sipariş Oluşturulamıyor
            </h2>

            <p>
                Önce bir tarif oluşturmalısınız.
            </p>

            <a href="tarifler.php">
                Tariflere Git
            </a>

        </section>


    <?php else: ?>


        <section class="card">

            <h2>
                Yeni Sipariş
            </h2>


            <form method="POST">

                <input
                    type="hidden"
                    name="islem"
                    value="olustur"
                >


                <div class="form-group">

                    <label for="yemek_id">
                        Yemek
                    </label>


                    <select
                        id="yemek_id"
                        name="yemek_id"
                        required
                    >

                        <option value="">
                            Yemek seçin
                        </option>


                        <?php foreach (
                            $yemekler
                            as $yemek
                        ): ?>

                            <option
                                value="<?php
                                echo (int)$yemek["id"];
                                ?>"
                            >

                                <?php
                                echo htmlspecialchars(
                                    $yemek["ad"]
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="porsiyon">
                        Porsiyon Sayısı
                    </label>


                    <input
                        type="number"
                        id="porsiyon"
                        name="porsiyon"
                        min="1"
                        step="1"
                        placeholder="Örneğin: 6"
                        required
                    >

                </div>


                <button
                    type="submit"
                    class="button"
                >
                    Siparişi Gönder
                </button>

            </form>


            <p>

                <small>

                    Stok yeterliyse sipariş oluşturulur
                    ve kullanılan malzemeler stoktan düşülür.
                    Stok yetersizse sipariş oluşturulmaz
                    ve eksik miktarlar alışveriş listesine eklenir.

                </small>

            </p>

        </section>

    <?php endif; ?>


    <section class="card">

        <h2>
            Geçmiş Siparişler
        </h2>


        <?php if (
            count($siparisler) === 0
        ): ?>

            <p class="empty-message">
                Henüz sipariş oluşturulmadı.
            </p>


        <?php else: ?>


            <?php foreach (
                $siparisler
                as $siparis
            ): ?>

                <div class="list-item">

                    <div style="width: 100%;">

                        <strong>

                            <?php
                            echo htmlspecialchars(
                                $siparis[
                                    "yemek_ad"
                                ] ??
                                "Bilinmeyen yemek"
                            );
                            ?>

                        </strong>


                        <div class="unit">

                            <?php
                            echo (int)(
                                $siparis[
                                    "porsiyon"
                                ] ?? 0
                            );
                            ?>

                            porsiyon

                            -

                            <?php
                            echo htmlspecialchars(
                                $siparis[
                                    "tarih"
                                ] ?? ""
                            );
                            ?>

                            -

                            <?php
                            echo htmlspecialchars(
                                $siparis[
                                    "durum"
                                ] ?? ""
                            );
                            ?>

                        </div>


                        <?php
                        $gereksinimler =
                            $siparis[
                                "gereksinimler"
                            ] ?? [];
                        ?>


                        <?php if (
                            count(
                                $gereksinimler
                            ) > 0
                        ): ?>

                            <div
                                style="
                                    margin-top: 10px;
                                "
                            >

                                <?php foreach (
                                    $gereksinimler
                                    as $gereksinim
                                ): ?>

                                    <div>

                                        <?php
                                        echo htmlspecialchars(
                                            $gereksinim[
                                                "ad"
                                            ] ?? ""
                                        );
                                        ?>

                                        -

                                        <?php
                                        echo htmlspecialchars(
                                            siparisMiktariGoster(
                                                $gereksinim[
                                                    "miktar"
                                                ] ?? 0
                                            )
                                        );
                                        ?>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </div>


                    <form method="POST">

                        <input
                            type="hidden"
                            name="islem"
                            value="sil"
                        >


                        <input
                            type="hidden"
                            name="id"
                            value="<?php
                            echo (int)$siparis["id"];
                            ?>"
                        >


                        <button
                            type="submit"
                            class="delete-button"
                        >
                            Sil
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>


</main>

</body>

</html>