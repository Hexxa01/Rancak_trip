"""Uji browser untuk server lokal dengan database terpisah dan pekerja antrean."""
import os
import re
import time
from pathlib import Path
from uuid import uuid4

from playwright.sync_api import expect, sync_playwright

ROOT = Path(__file__).resolve().parents[1]
BASE = os.getenv("RANCAK_WEB_TEST_URL", "http://127.0.0.1:3001").rstrip("/")
assert re.fullmatch(r"http://(127\.0\.0\.1|localhost):[0-9]+", BASE), "Gunakan server pengujian lokal."
MAILBOX = ROOT / "services/api/storage/app/private/kotak-akun"
EMAIL = f"uji-web-{uuid4().hex}@example.test"
PASSWORD = "Uji aplikasi " + uuid4().hex


def code(subject):
    for _ in range(50):
        for message in MAILBOX.glob("*.txt"):
            text = message.read_text()
            if text.startswith(f"{EMAIL}\n{subject}\n"):
                return re.search(r"[a-f0-9]{64}$", text).group()
        time.sleep(0.2)
    raise AssertionError("Kode untuk akun pengujian tidak masuk ke kotak lokal.")


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(
        executable_path=os.getenv("CHROMIUM_BIN", "/usr/bin/chromium"),
        args=["--no-sandbox", "--disable-dev-shm-usage"],
    )
    context = browser.new_context(viewport={"width": 360, "height": 800})
    page = context.new_page()
    page.set_default_timeout(10_000)
    page.goto(f"{BASE}/wisata")
    expect(page.get_by_role("heading", name="Kenali ranah Minang")).to_be_visible()
    assert context.request.get(f"{BASE}/wisata/api/me/itineraries").status == 401
    assert context.request.post(f"{BASE}/wisata/api/auth/login", data={}).status == 419
    page.get_by_role("button", name="Masuk", exact=True).click()
    page.get_by_role("button", name="Daftar", exact=True).click()
    page.get_by_label("Nama", exact=True).fill("Pelancong Uji")
    page.get_by_label("Email", exact=True).fill(EMAIL)
    page.get_by_label("Sandi", exact=True).fill(PASSWORD)
    page.get_by_label("Ulangi sandi").fill(PASSWORD)
    page.get_by_role("button", name="Daftar", exact=True).click()
    expect(page.get_by_role("heading", name="Verifikasi email")).to_be_visible()
    page.get_by_label("Kode dari email").fill(code("Verifikasi email Rancak Trip"))
    page.get_by_role("button", name="Verifikasi", exact=True).click()
    expect(page.get_by_text("Peran aktif: Wisatawan")).to_be_visible()
    assert next(cookie for cookie in context.cookies() if cookie["name"] == "rancak_e2e")["httpOnly"]
    assert page.evaluate("document.documentElement.scrollWidth === innerWidth")

    page.get_by_role("button", name="Eksplorasi", exact=True).click()
    page.get_by_role("button", name="Lihat detail", exact=True).first.click()
    page.get_by_role("button", name="Simpan sebagai favorit", exact=True).click()
    expect(page.get_by_role("button", name="Hapus favorit", exact=True)).to_be_visible()
    page.get_by_role("button", name="Favorit", exact=True).click()
    expect(page.get_by_role("button", name="Lihat detail", exact=True)).to_have_count(1)

    page.get_by_role("button", name="Trip Planner", exact=True).click()
    page.get_by_role("button", name="Buat perjalanan", exact=True).click()
    page.get_by_label("Nama perjalanan").fill("Rencana perjalanan uji")
    page.get_by_label("Tanggal mulai").fill("2026-12-10")
    page.get_by_label("Tanggal selesai").fill("2026-12-11")
    page.get_by_role("button", name="Buat perjalanan", exact=True).click()
    expect(page.get_by_role("heading", name="2026-12-11")).to_be_visible()
    page.get_by_role("button", name="Pilih dari favorit", exact=True).first.click()
    page.get_by_role("button", name="Pilih destinasi", exact=True).click()
    page.get_by_label("Waktu kunjungan").fill("09:00")
    page.get_by_label("Durasi (menit)").fill("90")
    page.get_by_role("button", name="Simpan perubahan").click()
    expect(page.get_by_label("Waktu kunjungan")).to_have_value("09:00")
    expect(page.get_by_text("Perjalanan disimpan.")).to_be_visible()

    page.reload()
    page.get_by_role("button", name="Trip Planner", exact=True).click()
    page.get_by_role("button", name="Buka", exact=True).click()
    expect(page.get_by_label("Durasi (menit)")).to_have_value("90")
    page.get_by_role("button", name="Profil", exact=True).click()
    page.get_by_role("button", name="Keluar", exact=True).click()
    expect(page.get_by_role("heading", name="Kenali ranah Minang")).to_be_visible()
    assert context.request.get(f"{BASE}/wisata/api/me/favorites").status == 401

    page.get_by_role("button", name="Masuk", exact=True).click()
    page.get_by_role("button", name="Lupa sandi", exact=True).click()
    page.get_by_label("Email", exact=True).fill(EMAIL)
    page.get_by_role("button", name="Lupa sandi", exact=True).click()
    expect(page.get_by_role("heading", name="Atur ulang sandi")).to_be_visible()
    new_password = "Sandi baru " + uuid4().hex
    page.get_by_label("Email", exact=True).fill(EMAIL)
    page.get_by_label("Kode dari email").fill(code("Atur ulang sandi Rancak Trip"))
    page.get_by_label("Sandi", exact=True).fill(new_password)
    page.get_by_label("Ulangi sandi").fill(new_password)
    page.get_by_role("button", name="Atur ulang sandi", exact=True).click()
    expect(page.get_by_role("heading", name="Masuk", exact=True)).to_be_visible()
    page.get_by_label("Email", exact=True).fill(EMAIL)
    page.get_by_label("Sandi", exact=True).fill(new_password)
    page.locator("#page").get_by_role("button", name="Masuk", exact=True).click()
    expect(page.get_by_role("heading", name="Profil")).to_be_visible()
    page.get_by_role("button", name="Daftar Pokdarwis").click()
    page.get_by_label("Wilayah").select_option(index=1)
    for label, value in [("Nama organisasi", "Kelompok uji"), ("Deskripsi", "Kelompok untuk pengujian"), ("Alamat", "Alamat uji"), ("Penanggung jawab", "Pengelola"), ("Telepon organisasi", "08110000000")]:
        page.get_by_label(label, exact=True).fill(value)
    page.get_by_role("button", name="Aktifkan Pokdarwis").click()
    title = "Destinasi uji " + uuid4().hex[:8]
    page.get_by_label("Nama destinasi").fill(title)
    page.get_by_role("button", name="Buat draf").click()
    page.get_by_label("Kategori", exact=True).select_option(index=1)
    for label, value in [("Ringkasan", "Ringkasan pengujian"), ("Deskripsi lengkap", "Keterangan pengujian"), ("Alamat", "Alamat uji"), ("Lintang", "-0.91"), ("Bujur", "100.35")]:
        page.get_by_label(label, exact=True).fill(value)
    page.get_by_role("button", name="Simpan draf").click()
    expect(page.get_by_role("link",name="Buka lokasi di Google Maps")).to_be_visible()
    page.on("dialog", lambda dialog: dialog.accept())
    page.get_by_role("button",name="Terbitkan draf tersimpan").click()
    expect(page.get_by_text("Versi 3",exact=False)).to_be_visible()
    record=context.request.get(f"{BASE}/api/v1/destinations",params={"search":title}).json()["data"][0]
    with page.expect_popup() as popup:
        page.get_by_role("button",name="Pilih pin lokasi").click()
    picker=popup.value
    picker.get_by_label("Lintang").fill("-1.25")
    picker.get_by_role("button",name="Gunakan koordinat").click()
    expect(page.get_by_label("Lintang",exact=True)).to_have_value("-1.25")
    page.get_by_role("button",name="Simpan draf").click()
    expect(page.get_by_role("link",name="Buka lokasi di Google Maps")).to_have_attribute("href",re.compile(".*-1.25.*"))
    public=f"{BASE}/api/v1/destinations/{record['id']}"
    assert context.request.get(public).json()["data"]["latitude"]==-0.91
    page.get_by_role("button",name="Terbitkan draf tersimpan").click()
    expect(page.get_by_text("Versi 5",exact=False)).to_be_visible()
    assert context.request.get(public).json()["data"]["latitude"]==-1.25
    page.get_by_label("Status operasional", exact=True).select_option("TEMPORARILY_CLOSED")
    page.get_by_label("Alasan",exact=True).fill("Perawatan")
    page.get_by_role("button",name="Simpan status").click()
    expect(page.get_by_text("status_operasional_diubah",exact=False)).to_be_visible()
    assert context.request.get(public).json()["data"]["operation_status"]=="TEMPORARILY_CLOSED"
    assert page.evaluate("document.documentElement.scrollWidth === innerWidth")
    browser.close()

print("LULUS: akses tamu, CSRF, daftar, verifikasi, favorit, itinerary, pemulihan, keluar, reset, dan masuk kembali, onboarding Pokdarwis, penerbitan, pemilihan koordinat dan perubahan status.")
