"""tests/look.py ADDRESS USER PASSWORD : a person uses the Smart Picker in Text; pictures in shots/"""
import base64, os, sys, urllib.request
from playwright.sync_api import sync_playwright
at, user, word = sys.argv[1:]; os.makedirs("shots", exist_ok=True)
auth = "Basic " + base64.b64encode(f"{user}:{word}".encode()).decode()
text = "# Which tool for our bookings?\n\nWe are twelve people. What we looked at:\n\n".encode()
urllib.request.urlopen(urllib.request.Request(f"{at}/remote.php/dav/files/{user}/Bookings.md", data=text, method="PUT", headers={"Authorization": auth}))
with sync_playwright() as pw:
    p = pw.chromium.launch().new_page(viewport={"width": 1280, "height": 800}); p.set_default_timeout(30000); n = 0
    def shot(name):
        global n
        n += 1; p.screenshot(path=f"shots/{n:02d}-{name}.png")
    try:
        p.goto(at + "/login"); p.fill("#user", user); p.fill("#password", word); p.press("#password", "Enter"); p.wait_for_timeout(8000)
        for _ in range(3): p.keyboard.press("Escape"); p.wait_for_timeout(500)
        p.goto(at + "/apps/files/files"); p.wait_for_timeout(6000); p.keyboard.press("Escape"); shot("files")
        p.locator('[data-cy-files-list-row-name="Bookings.md"] [data-cy-files-list-row-name-link]').click()
        p.wait_for_timeout(8000)  # the file list has an editor of its own (Readme.md), so take the one in the viewer
        e = p.locator(".ProseMirror[contenteditable=true]").filter(has_text="Which tool for our bookings").last; e.wait_for()
        for tool in ("calendly", "acuity"):
            e.click(); p.keyboard.press("Control+End"); p.keyboard.press("Enter"); p.keyboard.type("/software", delay=120); p.wait_for_timeout(2500); shot("slash")
            p.keyboard.press("Enter"); p.wait_for_timeout(2500); shot("picker")
            p.keyboard.type(tool + " 12", delay=90); p.wait_for_timeout(5000); shot("typed")
            p.get_by_role("option").first.click(); p.wait_for_timeout(6000); shot("card")
        assert "Calendly: " in p.content(), "no card"
        print("the card stands in the text")
    except Exception as x:
        shot("error"); print(str(x)[:900]); sys.exit(1)
