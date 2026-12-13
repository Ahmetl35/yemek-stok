document.addEventListener("DOMContentLoaded", function () {

    const favoriSecim = document.getElementById("favori-bolum");
    const favoriKaydet = document.getElementById("favori-kaydet");
    const favoriGit = document.getElementById("favori-git");
    const favoriMesaj = document.getElementById("favori-mesaj");

    const kayitliFavori =
        localStorage.getItem("favoriBolum");

    if (favoriSecim && kayitliFavori) {

        favoriSecim.value = kayitliFavori;

        if (favoriGit) {

            favoriGit.href = kayitliFavori;

            favoriGit.style.display = "inline-block";
        }
    }

    if (favoriKaydet) {

        favoriKaydet.addEventListener("click", function () {

            const secilenBolum = favoriSecim.value;

            if (secilenBolum === "") {

                if (favoriMesaj) {

                    favoriMesaj.textContent =
                        "Önce bir bölüm seçmelisiniz.";

                    favoriMesaj.className =
                        "message error";
                }

                return;
            }


            localStorage.setItem(
                "favoriBolum",
                secilenBolum
            );


            if (favoriGit) {

                favoriGit.href =
                    secilenBolum;

                favoriGit.style.display =
                    "inline-block";
            }


            if (favoriMesaj) {

                favoriMesaj.textContent =
                    "Favori bölümünüz kaydedildi.";

                favoriMesaj.className =
                    "message success";
            }
        });
    }
});