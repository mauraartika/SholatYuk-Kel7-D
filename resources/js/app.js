import '../css/notifikasi-teman.css';

import './bootstrap';
import './jadwal-sholat';
import './prayer-notif';
import './notifikasi-teman';

function showPrayerModal(name, time = "") {
    // hapus modal lama jika masih ada
    document.querySelector(".prayer-modal")?.remove();

    const modal = document.createElement("div");
    modal.className = "prayer-modal";
    modal.setAttribute("role", "dialog");
    modal.setAttribute("aria-modal", "true");
    modal.setAttribute("aria-labelledby", "prayerModalTitle");

    modal.innerHTML = `
        <div class="prayer-modal-card">
            <div class="prayer-modal-icon">☾</div>
            <div class="prayer-modal-eyebrow">Waktu Sholat</div>
            <h3 class="prayer-modal-title" id="prayerModalTitle">Waktu ${name}</h3>
            ${time ? `<div class="prayer-modal-time">${time} WIB</div>` : ""}
            <p class="prayer-modal-text">
                Waktu sholat telah tiba. Mari tunaikan ibadah sholat.
            </p>
            <button class="prayer-modal-btn" type="button">Tutup</button>
        </div>
    `;

    document.body.appendChild(modal);

    const close = () => {
        modal.classList.remove("show");
        document.removeEventListener("keydown", onKey);
        setTimeout(() => modal.remove(), 250);
    };
    const onKey = (e) => e.key === "Escape" && close();

    modal.querySelector(".prayer-modal-btn").addEventListener("click", close);
    modal.addEventListener("click", (e) => e.target === modal && close());
    document.addEventListener("keydown", onKey);

    // trigger animasi masuk
    requestAnimationFrame(() => modal.classList.add("show"));
    modal.querySelector(".prayer-modal-btn").focus();
}
