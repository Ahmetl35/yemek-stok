<?php

require_once "functions.php";

girisKontrol();

$dosya = __DIR__ . "/data/yemekler.json";

$mesaj = "";
$hata = "";

$yemekler = jsonOku($dosya);




if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "ekle"
) {

    $ad = trim($_POST["ad"] ?? "");
    $aciklama = trim($_POST["aciklama"] ?? "");

    if ($ad === "") {

        $hata = "Yemek adı boş bırakılamaz.";

    } else {

        $yeniId = 1;

        foreach ($yemekler as $yemek) {

            if ((int)($yemek["id"] ?? 0) >= $yeniId) {
                $yeniId = (int)$yemek["id"] + 1;
            }
        }

        $yemekler[] = [
            "id" => $yeniId,
            "ad" => $ad,
            "aciklama" => $aciklama
        ];

        if (jsonYaz($dosya, $yemekler)) {

            $mesaj = "Yemek başarıyla eklendi.";

        } else {

            $hata = "Yemek kaydedilemedi.";
        }
    }
}




if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "sil"
) {

    $id = (int)($_POST["id"] ?? 0);

    $yeniListe = [];
    $bulundu = false;

    foreach ($yemekler as $yemek) {

        if ((int)($yemek["id"] ?? 0) === $id) {

            $bulundu = true;
            continue;
        }

        $yeniListe[] = $yemek;
    }

    if (!$bulundu) {

        $hata = "Silinecek yemek bulunamadı.";

    } elseif (jsonYaz($dosya, $yeniListe)) {

        $yemekler = $yeniListe;
        $mesaj = "Yemek başarıyla silindi.";

    } else {

        $hata = "Yemek silinemedi.";
    }
}




if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "guncelle"
) {

    $id = (int)($_POST["id"] ?? 0);
    $ad = trim($_POST["ad"] ?? "");
    $aciklama = trim($_POST["aciklama"] ?? "");

    if ($ad === "") {

        $hata = "Yemek adı boş bırakılamaz.";

    } else {

        $bulundu = false;

        foreach ($yemekler as &$yemek) {

            if ((int)($yemek["id"] ?? 0) === $id) {

                $yemek["ad"] = $ad;
                $yemek["aciklama"] = $aciklama;

                $bulundu = true;
                break;
            }
        }

        unset($yemek);

        if (!$bulundu) {

            $hata = "Güncellenecek yemek bulunamadı.";

        } elseif (jsonYaz($dosya, $yemekler)) {

            $mesaj = "Yemek başarıyla güncellendi.";

        } else {

            $hata = "Yemek güncellenemedi.";
        }
    }
}



$duzenlenecekYemek = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    foreach ($yemekler as $yemek) {

        if ((int)($yemek["id"] ?? 0) === $editId) {

            $duzenlenecekYemek = $yemek;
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

    <title>Yemekler - Yemek Üretimi ve Stok Planlama</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<main class="container">

    <div class="page-header">

        <div>

            <h1>Yemek Yönetimi</h1>

            <p>Yemek kayıtlarını buradan yönetin.</p>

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
            <?php echo htmlspecialchars($mesaj); ?>
        </div>

    <?php endif; ?>


    <?php if ($hata !== ""): ?>

        <div class="message error">
            <?php echo htmlspecialchars($hata); ?>
        </div>

    <?php endif; ?>


    <?php if ($duzenlenecekYemek === null): ?>

        <section class="card">

            <h2>Yeni Yemek Ekle</h2>

            <form method="POST">

                <input
                    type="hidden"
                    name="islem"
                    value="ekle"
                >

                <div class="form-group">

                    <label for="ad">
                        Yemek Adı
                    </label>

                    <input
                        type="text"
                        id="ad"
                        name="ad"
                        placeholder="Örneğin: Tavuklu Pilav"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="aciklama">
                        Açıklama
                    </label>

                    <textarea
                        id="aciklama"
                        name="aciklama"
                        rows="4"
                        placeholder="Yemek hakkında kısa açıklama"
                    ></textarea>

                </div>


                <button
                    type="submit"
                    class="button"
                >
                    Yemek Ekle
                </button>

            </form>

        </section>

    <?php else: ?>

        <section class="card">

            <h2>Yemek Güncelle</h2>

            <form method="POST">

                <input
                    type="hidden"
                    name="islem"
                    value="guncelle"
                >

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int)$duzenlenecekYemek["id"]; ?>"
                >


                <div class="form-group">

                    <label for="guncelle-ad">
                        Yemek Adı
                    </label>

                    <input
                        type="text"
                        id="guncelle-ad"
                        name="ad"
                        value="<?php echo htmlspecialchars($duzenlenecekYemek["ad"]); ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="guncelle-aciklama">
                        Açıklama
                    </label>

                    <textarea
                        id="guncelle-aciklama"
                        name="aciklama"
                        rows="4"
                    ><?php echo htmlspecialchars($duzenlenecekYemek["aciklama"] ?? ""); ?></textarea>

                </div>


                <button
                    type="submit"
                    class="button"
                >
                    Güncelle
                </button>

                <a
                    href="yemekler.php"
                    class="cancel-link"
                >
                    İptal
                </a>

            </form>

        </section>

    <?php endif; ?>


    <section class="card">

        <h2>Kayıtlı Yemekler</h2>


        <?php if (count($yemekler) === 0): ?>

            <p class="empty-message">
                Henüz yemek eklenmedi.
            </p>

        <?php else: ?>

            <?php foreach ($yemekler as $yemek): ?>

                <div class="list-item">

                    <div>

                        <strong>
                            <?php echo htmlspecialchars($yemek["ad"]); ?>
                        </strong>

                        <?php if (!empty($yemek["aciklama"])): ?>

                            <div class="unit">
                                <?php echo htmlspecialchars($yemek["aciklama"]); ?>
                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="actions">

                        <a
                            href="yemekler.php?edit=<?php echo (int)$yemek["id"]; ?>"
                            class="edit-link"
                        >
                            Güncelle
                        </a>


                        <form method="POST">

                            <input
                                type="hidden"
                                name="islem"
                                value="sil"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?php echo (int)$yemek["id"]; ?>"
                            >

                            <button
                                type="submit"
                                class="delete-button"
                            >
                                Sil
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

</body>

</html>