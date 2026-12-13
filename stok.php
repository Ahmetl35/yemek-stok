<?php

require_once "functions.php";

girisKontrol();

$stokDosyasi = __DIR__ . "/data/stok.json";
$malzemeDosyasi = __DIR__ . "/data/malzemeler.json";

$mesaj = "";
$hata = "";

$stoklar = jsonOku($stokDosyasi);
$malzemeler = jsonOku($malzemeDosyasi);

function stokMalzemeBul($malzemeler, $id)
{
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


function stokGramaCevir($miktar, $birim)
{
    $miktar = (float)$miktar;

    if ($birim === "kg") {
        return $miktar * 1000;
    }

    if ($birim === "g") {
        return $miktar;
    }

    return null;
}


function stokMiktariGoster($gram)
{
    $gram = round((float)$gram, 2);

    if ($gram < 0) {
        $gram = 0;
    }

    $kg = floor($gram / 1000);

    $g = round(
        $gram - ($kg * 1000),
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

        $sonuc = "0 g";
    }


    return $sonuc;
}


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "guncelle"
) {

    $malzemeId =
        (int)(
            $_POST["malzeme_id"] ?? 0
        );

    $miktar =
        trim(
            $_POST["miktar"] ?? ""
        );

    $birim =
        trim(
            $_POST["birim"] ?? ""
        );


    $malzeme =
        stokMalzemeBul(
            $malzemeler,
            $malzemeId
        );


    if ($malzeme === null) {

        $hata =
            "Geçerli bir malzeme bulunamadı.";

    } elseif (
        !in_array(
            $birim,
            ["g", "kg"],
            true
        )
    ) {

        $hata =
            "Birim sadece g veya kg olabilir.";

    } elseif (
        $miktar === "" ||
        !is_numeric($miktar) ||
        (float)$miktar < 0
    ) {

        $hata =
            "Miktar 0 veya daha büyük olmalıdır.";

    } else {

        $toplamGram =
            stokGramaCevir(
                $miktar,
                $birim
            );


        if ($toplamGram === null) {

            $hata =
                "Geçersiz miktar birimi.";

        } else {

            $bulundu = false;

            foreach (
                $stoklar
                as &$stok
            ) {

                if (
                    (int)(
                        $stok["malzeme_id"] ?? 0
                    )
                    === $malzemeId
                ) {

                    $stok["miktar"] =
                        $toplamGram;

                    $stok["birim"] =
                        "g";

                    $bulundu = true;

                    break;
                }
            }


            unset($stok);


            if (!$bulundu) {

                $stoklar[] = [

                    "malzeme_id" =>
                        $malzemeId,

                    "miktar" =>
                        $toplamGram,

                    "birim" =>
                        "g"
                ];
            }

            if (
                jsonYaz(
                    $stokDosyasi,
                    $stoklar
                )
            ) {

                $mesaj =
                    $malzeme["ad"] .
                    " stok miktarı güncellendi.";

            } else {

                $hata =
                    "Stok kaydedilemedi.";
            }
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
        Stok Yönetimi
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
                Stok Yönetimi
            </h1>

            <p>
                Malzemelerin mevcut stok miktarlarını yönetin.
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
            echo htmlspecialchars(
                $hata
            );
            ?>

        </div>

    <?php endif; ?>


    <?php if (
        count($malzemeler) === 0
    ): ?>


        <section class="card">

            <h2>
                Stok Oluşturulamıyor
            </h2>

            <p>
                Önce malzeme eklemelisiniz.
            </p>

            <a href="malzemeler.php">
                Malzemelere Git
            </a>

        </section>


    <?php else: ?>


        <section class="card">

            <h2>
                Mevcut Stoklar
            </h2>


            <?php foreach (
                $malzemeler
                as $malzeme
            ): ?>


                <?php
                $stokGram = 0;


                foreach (
                    $stoklar
                    as $stok
                ) {

                    if (
                        (int)(
                            $stok["malzeme_id"] ?? 0
                        )
                        ===
                        (int)$malzeme["id"]
                    ) {

                        /*
                         * Yeni sistemde stoklar
                         * gram olarak tutuluyor.
                         *
                         * Eski bir kg kaydı varsa
                         * yine düzgün çevirelim.
                         */

                        if (
                            ($stok["birim"] ?? "g")
                            === "kg"
                        ) {

                            $stokGram =
                                stokGramaCevir(
                                    $stok["miktar"] ?? 0,
                                    "kg"
                                );

                        } else {

                            $stokGram =
                                (float)(
                                    $stok["miktar"] ?? 0
                                );
                        }

                        break;
                    }
                }

                ?>


                <div class="list-item">


                    <div>

                        <strong>

                            <?php
                            echo htmlspecialchars(
                                $malzeme["ad"]
                            );
                            ?>

                        </strong>


                        <span class="unit">

                            <?php
                            echo htmlspecialchars(
                                stokMiktariGoster(
                                    $stokGram
                                )
                            );
                            ?>

                        </span>

                    </div>


                    <form
                        method="POST"
                        style="
                            display: flex;
                            align-items: center;
                            gap: 8px;
                        "
                    >

                        <input
                            type="hidden"
                            name="islem"
                            value="guncelle"
                        >


                        <input
                            type="hidden"
                            name="malzeme_id"
                            value="<?php
                            echo (int)$malzeme["id"];
                            ?>"
                        >


                        <input
                            type="number"
                            name="miktar"
                            min="0"
                            step="0.01"
                            value="0"
                            style="width: 110px;"
                            required
                        >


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


                        <button
                            type="submit"
                            class="button"
                        >
                            Kaydet
                        </button>

                    </form>


                </div>


            <?php endforeach; ?>


        </section>


    <?php endif; ?>


</main>

</body>

</html>