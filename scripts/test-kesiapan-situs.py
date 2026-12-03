"""Uji pembaca tamu, fokus papan ketik, lebar layar, dan pemulihan koneksi."""
import os
import re
from playwright.sync_api import expect, sync_playwright

base = os.getenv("RANCAK_WEB_TEST_URL", "http://127.0.0.1:3000")
assert re.fullmatch(r"http://(127\.0\.0\.1|localhost):[0-9]+", base)
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv("CHROMIUM_BIN", "/usr/bin/chromium"))
    page = browser.new_page()
    for width in (320, 390, 768, 1280):
        page.set_viewport_size({"width": width, "height": 820})
        page.goto(base + "/wisata")
        expect(page.get_by_role("heading", name="Kenali ranah Minang")).to_be_visible()
        page.get_by_role("button", name="Eksplorasi", exact=True).focus()
        page.keyboard.press("Enter")
        expect(page.get_by_role("heading", name="Eksplorasi")).to_be_focused()
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        assert page.locator("html").get_attribute("lang") == "id"
    page.context.set_offline(True)
    page.get_by_role("button", name="Eksplorasi", exact=True).click()
    expect(page.get_by_role("button", name="Coba lagi")).to_be_visible()
    page.context.set_offline(False)
    page.get_by_role("button", name="Coba lagi").click()
    expect(page.get_by_role("heading", name="Eksplorasi")).to_be_focused()
    expect(page.get_by_role("button", name="Lihat detail").first).to_be_visible()
    browser.close()
print("Lulus 4 ukuran layar, navigasi papan ketik, fokus dan percobaan ulang setelah putus jaringan.")
