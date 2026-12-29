"""tests/api.py ADDRESS USER PASSWORD : searches and resolves in a running Nextcloud, with the live answers"""
import base64, json, sys, urllib.parse, urllib.request
at, user, word = sys.argv[1:]
def ask(path, **q):
    r = urllib.request.Request(f"{at}/ocs/v2.php/{path}?" + urllib.parse.urlencode({"format": "json", **q}), headers={
        "OCS-APIRequest": "true", "Authorization": "Basic " + base64.b64encode(f"{user}:{word}".encode()).decode()})
    return json.load(urllib.request.urlopen(r, timeout=60))["ocs"]["data"]
def search(term):
    return [e["resourceUrl"] for e in ask("search/providers/softwarecost-tools/search", term=term)["entries"]]
def card(link):
    return list(ask("references/resolve", reference=link)["references"].values())[0]
T = "https://skiptherest.com/tools/"
assert search("calendly 12") == [T + "calendly?people=12"], search("calendly 12")
assert search("Calendly") == [T + f"calendly?people={n}" for n in (5, 10, 25)]
assert T + "zoho-crm?people=10" in search("zoho")
assert search("a") == [] and search("nosuchtool 3") == []
c = card(T + "calendly?people=12")
print(json.dumps(c["openGraphObject"], indent=1))
assert c["openGraphObject"]["name"].startswith("Calendly: ") and "12 people" in c["openGraphObject"]["description"]
assert card(T + "no-such-tool?people=3") is None
assert any(p["id"] == "softwarecost" and p["search_providers_ids"] == ["softwarecost-tools"] for p in ask("references/providers"))
print("all right")
