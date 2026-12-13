<?php

require_once "functions.php";

girisKontrol();

$tarifDosyasi = __DIR__ . "/data/tarifler.json";
$yemekDosyasi = __DIR__ . "/data/yemekler.json";
$malzemeDosyasi = __DIR__ . "/data/malzemeler.json";

$mesaj = "";
$hata = "";

$tarifler = jsonOku($tarifDosyasi);
$yemekler = jsonOku($yemekDosyasi);
$malzemeler = jsonOku($malzemeDosyasi);


function yemekBul($yemekler, $id)
{
    foreach ($yemekler as $yemek) {

        if ((int)($yemek["id"] ?? 0) === (int)$id) {
            return $yemek;
        }
    }

    return null;
}


function malzemeBul($malzemeler, $id)
{
    foreach ($malzemeler as $malzeme) {

        if ((int)($malzeme["id"] ?? 0) === (int)$id) {
            return $malzeme;
        }
    }

    return null;
}


function sonrakiId($liste)
{
    $id = 1;

    foreach ($liste as $kayit) {

        if ((int)($kayit["id"] ?? 0) >= $id) {
            $id = (int)$kayit["id"] + 1;
        }
    }

    return $id;
}


function tarifeGramaCevir($miktar, $birim)
{
    $miktar = (float)$miktar;

    if ($birim === "kg") {
        return $miktar * 1000;
    }

    return $miktar;
}

function tarifMiktariGoster($gram)
{
    $gram = round((float)$gram, 2);

    if ($gram < 0) {
        $gram = 0;
    }

    $kg = floor($gram / 1000);
    $g = round($gram - ($kg * 1000), 2);

    $sonuc = "";

    if ($kg > 0) {
        $sonuc .= $kg . " kg";
    }

    if ($g > 0) {

        if ($sonuc !== "") {
            $sonuc .= " ";
        }

        $sonuc .= $g . " g";
    }

    if ($sonuc === "") {
        $sonuc = "0 g";
    }

    return $sonuc;
}


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "toplu_ekle"
) {

    $yemekId = (int)($_POST["yemek_id"] ?? 0);

    $malzemeIds = $_POST["malzeme_id"] ?? [];
    $miktarlar = $_POST["miktar"] ?? [];
    $birimler = $_POST["birim"] ?? [];

    $yemek = yemekBul($yemekler, $yemekId);


    if ($yemek === null) {

        $hata = "Geçerli bir yemek seçmelisiniz.";

    } elseif (
        !is_array($malzemeIds) ||
        !is_array($miktarlar) ||
        !is_array($birimler)
    ) {

        $hata = "Malzeme bilgileri düzgün gönderilmedi.";

    } else {

        $gecerliKayitlar = [];
        $secilenMalzemeler = [];


        foreach ($malzemeIds as $index => $malzemeId) {

            $malzemeId = (int)$malzemeId;

            $miktar =
                trim($miktarlar[$index] ?? "");

            $birim =
                trim($birimler[$index] ?? "");


            /*
             * Tamamen boş satırı atla.
             */

            if (
                $malzemeId === 0 &&
                $miktar === "" &&
                $birim === ""
            ) {
                continue;
            }


            $malzeme =
                malzemeBul(
                    $malzemeler,
                    $malzemeId
                );


            if ($malzeme === null) {

                $hata =
                    "Geçersiz malzeme seçildi.";

                break;
            }


            if (
                $miktar === "" ||
                !is_numeric($miktar) ||
                (float)$miktar <= 0
            ) {

                $hata =
                    $malzeme["ad"] .
                    " için geçerli bir miktar girin.";

                break;
            }

            if (!in_array(
                $birim,
                ["g", "kg"],
                true
            )) {

                $hata =
                    $malzeme["ad"] .
                    " için sadece g veya kg seçebilirsiniz.";

                break;
            }

            if (
                in_array(
                    $malzemeId,
                    $secilenMalzemeler,
                    true
                )
            ) {

                $hata =
                    $malzeme["ad"] .
                    " aynı tarifte iki kez kullanılamaz.";

                break;
            }

            foreach ($tarifler as $eskiTarif) {

                if (
                    (int)($eskiTarif["yemek_id"] ?? 0) ===
                    $yemekId &&
                    (int)($eskiTarif["malzeme_id"] ?? 0) ===
                    $malzemeId
                ) {

                    $hata =
                        $malzeme["ad"] .
                        " bu tarifte zaten bulunuyor.";

                    break 2;
                }
            }


            $secilenMalzemeler[] =
                $malzemeId;


            /*
             * Miktarı gram olarak sakla.
             */

            $gram =
                tarifeGramaCevir(
                    $miktar,
                    $birim
                );


            $gecerliKayitlar[] = [

                "malzeme_id" =>
                    $malzemeId,

                "miktar" =>
                    $gram,

                "birim" =>
                    "g"
            ];
        }


        if (
            $hata === "" &&
            count($gecerliKayitlar) === 0
        ) {

            $hata =
                "En az bir malzeme eklemelisiniz.";

        } elseif ($hata === "") {

            $yeniId =
                sonrakiId($tarifler);


            foreach (
                $gecerliKayitlar
                as $kayit
            ) {

                $tarifler[] = [

                    "id" =>
                        $yeniId,

                    "yemek_id" =>
                        $yemekId,

                    "malzeme_id" =>
                        $kayit["malzeme_id"],

                    "miktar" =>
                        $kayit["miktar"],

                    "birim" =>
                        "g"
                ];


                $yeniId++;
            }


            if (
                jsonYaz(
                    $tarifDosyasi,
                    $tarifler
                )
            ) {

                $mesaj =
                    $yemek["ad"] .
                    " tarifine " .
                    count($gecerliKayitlar) .
                    " malzeme eklendi.";

            } else {

                $hata =
                    "Tarif kaydedilemedi.";
            }
        }
    }
}


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "sil"
) {

    $id =
        (int)($_POST["id"] ?? 0);

    $yeniListe = [];
    $bulundu = false;


    foreach ($tarifler as $tarif) {

        if (
            (int)($tarif["id"] ?? 0) ===
            $id
        ) {

            $bulundu = true;
            continue;
        }


        $yeniListe[] =
            $tarif;
    }


    if (!$bulundu) {

        $hata =
            "Silinecek kayıt bulunamadı.";

    } elseif (
        jsonYaz(
            $tarifDosyasi,
            $yeniListe
        )
    ) {

        $tarifler =
            $yeniListe;

        $mesaj =
            "Tarif malzemesi silindi.";

    } else {

        $hata =
            "Tarif malzemesi silinemedi.";
    }
}




if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "guncelle"
) {

    $id =
        (int)($_POST["id"] ?? 0);

    $yemekId =
        (int)($_POST["yemek_id"] ?? 0);

    $malzemeId =
        (int)($_POST["malzeme_id"] ?? 0);

    $miktar =
        trim($_POST["miktar"] ?? "");

    $birim =
        trim($_POST["birim"] ?? "");


    $yemek =
        yemekBul(
            $yemekler,
            $yemekId
        );

    $malzeme =
        malzemeBul(
            $malzemeler,
            $malzemeId
        );


    if ($yemek === null) {

        $hata =
            "Geçerli bir yemek seçmelisiniz.";

    } elseif ($malzeme === null) {

        $hata =
            "Geçerli bir malzeme seçmelisiniz.";

    } elseif (
        $miktar === "" ||
        !is_numeric($miktar) ||
        (float)$miktar <= 0
    ) {

        $hata =
            "Geçerli bir miktar girin.";

    } elseif (!in_array(
        $birim,
        ["g", "kg"],
        true
    )) {

        $hata =
            "Birim sadece g veya kg olabilir.";

    } else {

        $ayniTarif = false;
        $bulundu = false;


        foreach ($tarifler as $tarif) {

            if (
                (int)($tarif["id"] ?? 0) !==
                $id &&

                (int)($tarif["yemek_id"] ?? 0) ===
                $yemekId &&

                (int)($tarif["malzeme_id"] ?? 0) ===
                $malzemeId
            ) {

                $ayniTarif = true;
                break;
            }
        }


        if ($ayniTarif) {

            $hata =
                "Bu malzeme tarifte zaten bulunuyor.";

        } else {

            foreach (
                $tarifler
                as &$tarif
            ) {

                if (
                    (int)($tarif["id"] ?? 0) ===
                    $id
                ) {

                    $tarif["yemek_id"] =
                        $yemekId;

                    $tarif["malzeme_id"] =
                        $malzemeId;

                    $tarif["miktar"] =
                        tarifeGramaCevir(
                            $miktar,
                            $birim
                        );

                    $tarif["birim"] =
                        "g";


                    $bulundu =
                        true;

                    break;
                }
            }


            unset($tarif);


            if (!$bulundu) {

                $hata =
                    "Güncellenecek kayıt bulunamadı.";

            } elseif (
                jsonYaz(
                    $tarifDosyasi,
                    $tarifler
                )
            ) {

                $mesaj =
                    "Tarif malzemesi güncellendi.";

            } else {

                $hata =
                    "Tarif güncellenemedi.";
            }
        }
    }
}


$duzenlenecekTarif =
    null;


if (isset($_GET["edit"])) {

    $editId =
        (int)$_GET["edit"];


    foreach ($tarifler as $tarif) {

        if (
            (int)($tarif["id"] ?? 0) ===
            $editId
        ) {

            $duzenlenecekTarif =
                $tarif;

            break;
        }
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
        Tarifler - Yemek Üretimi ve Stok Planlama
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

            <h1>Tarif Yönetimi</h1>

            <p>
                Bir yemeğin birden fazla malzemesini belirleyin.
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
            echo htmlspecialchars($mesaj);
            ?>

        </div>

    <?php endif; ?>


    <?php if ($hata !== ""): ?>

        <div class="message error">

            <?php
            echo htmlspecialchars($hata);
            ?>

        </div>

    <?php endif; ?>


    <?php if (count($yemekler) === 0): ?>

        <section class="card">

            <h2>Tarif Oluşturulamıyor</h2>

            <p>
                Önce bir yemek eklemelisiniz.
            </p>

            <a href="yemekler.php">
                Yemeklere Git
            </a>

        </section>


    <?php elseif (count($malzemeler) === 0): ?>

        <section class="card">

            <h2>Tarif Oluşturulamıyor</h2>

            <p>
                Önce malzeme eklemelisiniz.
            </p>

            <a href="malzemeler.php">
                Malzemelere Git
            </a>

        </section>


    <?php else: ?>


        <?php if ($duzenlenecekTarif === null): ?>

            <section class="card">

                <h2>Tarife Malzeme Ekle</h2>


                <form method="POST">

                    <input
                        type="hidden"
                        name="islem"
                        value="toplu_ekle"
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


                    <h3
                        style="
                            text-align: center;
                            margin-top: 25px;
                        "
                    >
                        Malzemeler
                    </h3>


                    <div id="malzeme-listesi">


                        <div
                            class="malzeme-satiri"
                        >


                            <div class="form-group">

                                <label>
                                    Malzeme
                                </label>


                                <select
                                    name="malzeme_id[]"
                                    required
                                >

                                    <option value="">
                                        Malzeme seçin
                                    </option>


                                    <?php foreach (
                                        $malzemeler
                                        as $malzeme
                                    ): ?>

                                        <option
                                            value="<?php
                                            echo (int)$malzeme["id"];
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $malzeme["ad"]
                                            );
                                            ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="form-group">

                                <label>
                                    Miktar
                                </label>


                                <input
                                    type="number"
                                    name="miktar[]"
                                    min="0.01"
                                    step="0.01"
                                    placeholder="Örneğin: 150"
                                    required
                                >

                            </div>


                            <div class="form-group">

                                <label>
                                    Birim
                                </label>


                                <select
                                    name="birim[]"
                                    required
                                >

                                    <option value="">
                                        Birim seçin
                                    </option>

                                    <option value="g">
                                        g
                                    </option>

                                    <option value="kg">
                                        kg
                                    </option>

                                </select>

                            </div>


                            <button
                                type="button"
                                class="delete-button satir-sil"
                            >
                                Satırı Sil
                            </button>

                        </div>

                    </div>


                    <br>


                    <button
                        type="button"
                        class="link-button"
                        id="malzeme-ekle"
                    >
                        + Malzeme Ekle
                    </button>


                    <br><br>


                    <button
                        type="submit"
                        class="button"
                    >
                        Tarifi Kaydet
                    </button>

                </form>

            </section>


        <?php else: ?>


            <?php

            $duzenlemeGram =
                (float)(
                    $duzenlenecekTarif["miktar"]
                    ?? 0
                );

            ?>

            <section class="card">

                <h2>Tarif Malzemesini Güncelle</h2>


                <form method="POST">

                    <input
                        type="hidden"
                        name="islem"
                        value="guncelle"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?php
                        echo (int)$duzenlenecekTarif["id"];
                        ?>"
                    >


                    <div class="form-group">

                        <label>
                            Yemek
                        </label>


                        <select
                            name="yemek_id"
                            required
                        >

                            <?php foreach (
                                $yemekler
                                as $yemek
                            ): ?>

                                <option
                                    value="<?php
                                    echo (int)$yemek["id"];
                                    ?>"
                                    <?php
                                    echo (
                                        (int)$yemek["id"] ===
                                        (int)$duzenlenecekTarif["yemek_id"]
                                    )
                                    ? "selected"
                                    : "";
                                    ?>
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

                        <label>
                            Malzeme
                        </label>


                        <select
                            name="malzeme_id"
                            required
                        >

                            <?php foreach (
                                $malzemeler
                                as $malzeme
                            ): ?>

                                <option
                                    value="<?php
                                    echo (int)$malzeme["id"];
                                    ?>"
                                    <?php
                                    echo (
                                        (int)$malzeme["id"] ===
                                        (int)$duzenlenecekTarif["malzeme_id"]
                                    )
                                    ? "selected"
                                    : "";
                                    ?>
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $malzeme["ad"]
                                    );
                                    ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Mevcut Miktar
                        </label>

                        <p>
                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    tarifMiktariGoster(
                                        $duzenlemeGram
                                    )
                                );
                                ?>
                            </strong>
                        </p>

                    </div>


                    <div class="form-group">

                        <label>
                            Yeni Miktar
                        </label>

                        <input
                            type="number"
                            name="miktar"
                            min="0.01"
                            step="0.01"
                            placeholder="Örneğin: 1250"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Birim
                        </label>


                        <select
                            name="birim"
                            required
                        >

                            <option value="g">
                                g
                            </option>

                            <option value="kg">
                                kg
                            </option>

                        </select>

                    </div>


                    <button
                        type="submit"
                        class="button"
                    >
                        Güncelle
                    </button>


                    <a
                        href="tarifler.php"
                        class="cancel-link"
                    >
                        İptal
                    </a>

                </form>

            </section>

        <?php endif; ?>


        <section class="card">

            <h2>Mevcut Tarifler</h2>


            <?php if (count($tarifler) === 0): ?>

                <p class="empty-message">
                    Henüz tarif oluşturulmadı.
                </p>


            <?php else: ?>


                <?php foreach (
                    $yemekler
                    as $yemek
                ): ?>


                    <?php

                    $yemekTarifleri =
                        [];

                    foreach (
                        $tarifler
                        as $tarif
                    ) {

                        if (
                            (int)(
                                $tarif["yemek_id"]
                                ?? 0
                            ) ===
                            (int)$yemek["id"]
                        ) {

                            $yemekTarifleri[] =
                                $tarif;
                        }
                    }

                    ?>


                    <?php if (
                        count($yemekTarifleri)
                        > 0
                    ): ?>

                        <div
                            class="list-item"
                        >

                            <div
                                style="width: 100%;"
                            >

                                <strong>

                                    <?php
                                    echo htmlspecialchars(
                                        $yemek["ad"]
                                    );
                                    ?>

                                </strong>


                                <?php foreach (
                                    $yemekTarifleri
                                    as $tarif
                                ): ?>


                                    <?php

                                    $malzeme =
                                        malzemeBul(
                                            $malzemeler,
                                            $tarif[
                                                "malzeme_id"
                                            ]
                                        );

                                    ?>


                                    <?php if (
                                        $malzeme !== null
                                    ): ?>

                                        <div
                                            style="
                                                margin-top: 10px;
                                                padding-top: 10px;
                                                border-top: 1px solid #ddd;
                                            "
                                        >

                                            <strong>

                                                <?php
                                                echo htmlspecialchars(
                                                    $malzeme["ad"]
                                                );
                                                ?>

                                            </strong>

                                            -

                                            <strong>

                                                <?php
                                                echo htmlspecialchars(
                                                    tarifMiktariGoster(
                                                        $tarif[
                                                            "miktar"
                                                        ] ?? 0
                                                    )
                                                );
                                                ?>

                                            </strong>


                                            &nbsp;


                                            <a
                                                href="tarifler.php?edit=<?php echo (int)$tarif["id"]; ?>"
                                                class="edit-link"
                                            >
                                                Güncelle
                                            </a>


                                            <form
                                                method="POST"
                                                style="display: inline;"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="islem"
                                                    value="sil"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?php
                                                    echo (int)$tarif["id"];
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

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                <?php endforeach; ?>


            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>


<script>

/*
|--------------------------------------------------------------------------
| Çoklu malzeme ekleme
|--------------------------------------------------------------------------
*/

const liste =
    document.getElementById(
        "malzeme-listesi"
    );

const ekleButonu =
    document.getElementById(
        "malzeme-ekle"
    );


if (
    liste &&
    ekleButonu
) {

    ekleButonu.addEventListener(
        "click",
        function () {

            const mevcutSatir =
                liste.querySelector(
                    ".malzeme-satiri"
                );

            const yeniSatir =
                mevcutSatir.cloneNode(
                    true
                );


            const selectler =
                yeniSatir.querySelectorAll(
                    "select"
                );

            const input =
                yeniSatir.querySelector(
                    'input[name="miktar[]"]'
                );


            selectler.forEach(
                function (select) {

                    select.selectedIndex =
                        0;

                }
            );


            if (input) {

                input.value =
                    "";

            }


            liste.appendChild(
                yeniSatir
            );

        }
    );


    /*
     * Satır sil
     */

    liste.addEventListener(
        "click",
        function (event) {

            if (
                event.target.classList.contains(
                    "satir-sil"
                )
            ) {

                const satir =
                    event.target.closest(
                        ".malzeme-satiri"
                    );

                const satirSayisi =
                    liste.querySelectorAll(
                        ".malzeme-satiri"
                    ).length;


                if (satirSayisi > 1) {

                    satir.remove();

                }

            }

        }
    );

}

</script>


</body>

</html>