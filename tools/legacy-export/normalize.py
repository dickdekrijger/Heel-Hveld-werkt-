"""Zet de ruwe export van de huidige backoffice om naar één snapshot in het formaat van de herbouw.

Gebruik: python3 -I normalize.py <exportmap> <uitvoer.json>
"""
import json
import re
import sys
from collections import Counter
from pathlib import Path

src = Path(sys.argv[1])
out = Path(sys.argv[2])


def load(name):
    p = src / f"{name}.json"
    return json.loads(p.read_text()) if p.exists() else {"heads": [], "rows": [], "records": {}}


def nn(v):
    """'None'/'' -> None; strings 'True'/'False' -> bool."""
    if v in (None, "", "None", "null"):
        return None
    if v in ("True", "true"):
        return True
    if v in ("False", "false"):
        return False
    return v


def first_path(v):
    if isinstance(v, dict):
        vals = [x for x in v.values() if x]
        return vals[0] if vals else None
    if isinstance(v, list):
        return v[0] if v else None
    return nn(v)


def to_int(v):
    v = nn(v)
    try:
        return int(float(v)) if v is not None else None
    except (TypeError, ValueError):
        return None


# ---------- TipTap JSON -> Markdown ----------
def marks(text, ms):
    for m in ms or []:
        t = m.get("type")
        if t == "bold":
            text = f"**{text}**" if text.strip() else text
        elif t == "italic":
            text = f"*{text}*" if text.strip() else text
        elif t == "link":
            text = f"[{text}]({m.get('attrs', {}).get('href', '')})"
    return text


def inline(nodes):
    s = ""
    for n in nodes or []:
        if n.get("type") == "text":
            s += marks(n.get("text", ""), n.get("marks"))
        elif n.get("type") == "hardBreak":
            s += "  \n"
        else:
            s += inline(n.get("content"))
    return s


def block(n, depth=0):
    t = n.get("type")
    c = n.get("content") or []
    if t == "doc":
        return "\n\n".join(filter(None, (block(x) for x in c))).strip()
    if t == "paragraph":
        return inline(c).strip()
    if t == "heading":
        lvl = max(2, min(4, int(n.get("attrs", {}).get("level", 2))))
        return "#" * lvl + " " + inline(c).strip()
    if t in ("bulletList", "orderedList"):
        lines = []
        for i, item in enumerate(c, 1):
            bullet = f"{i}." if t == "orderedList" else "-"
            parts = [block(x, depth + 1) for x in item.get("content") or []]
            text = "\n".join(p for p in parts if p)
            first, *rest = text.split("\n") if text else [""]
            lines.append("  " * depth + f"{bullet} {first}")
            lines += [("  " * (depth + 1)) + r.lstrip() for r in rest]
        return "\n".join(lines)
    if t == "blockquote":
        return "\n".join("> " + l for l in "\n\n".join(block(x) for x in c).split("\n"))
    if t == "horizontalRule":
        return "---"
    return inline(c).strip()


def description(v):
    if isinstance(v, dict) and v.get("type") == "doc":
        return block(v)
    if isinstance(v, str):
        if v.strip().startswith("<"):
            # eenvoudige HTML -> tekst
            v = re.sub(r"<(br|/p|/li|/h\d)[^>]*>", "\n", v)
            v = re.sub(r"<li[^>]*>", "- ", v)
            v = re.sub(r"<[^>]+>", "", v)
        return v.strip()
    return ""


# ---------- mappings ----------
LEAD = {"nieuw": "nieuw", "klaar_voor_update": "klaar-voor-update", "klaar-voor-update": "klaar-voor-update", "update": "klaar-voor-update",
        "gemaild": "gemaild", "gebeld": "gebeld", "opvolgen": "opvolgen", "akkoord": "akkoord", "klant": "klant",
        "geen_interesse": "geen-interesse", "geen-interesse": "geen-interesse"}
PLAN = {"klein": "klein", "middel": "middel", "groot": "groot", "op_maat": "op-maat", "op-maat": "op-maat", "maatwerk": "op-maat", "custom": "op-maat"}
INVOICE = {"concept": "concept", "verzonden": "open", "open": "open", "betaald": "betaald", "gecrediteerd": "gecrediteerd", "credited": "gecrediteerd", "paid": "betaald"}
OFFER = {"nieuw": "new", "new": "new", "in_behandeling": "in-behandeling", "in-behandeling": "in-behandeling", "geplaatst": "geplaatst", "afgesloten": "afgesloten"}
REQUEST = {"nieuw": "new", "new": "new", "kennismaking": "intake", "intake": "intake", "gematcht": "matched", "matched": "matched", "afgesloten": "closed", "closed": "closed"}
APP = {"new": "new", "nieuw": "new", "viewed": "viewed", "bekeken": "viewed", "invited": "invited", "uitgenodigd": "invited",
       "rejected": "rejected", "afgewezen": "rejected", "hired": "hired", "aangenomen": "hired"}
unknown = Counter()


def mapv(table, v, kind):
    v = nn(v)
    if v is None:
        return None
    key = str(v).lower()
    if key not in table:
        unknown[f"{kind}:{v}"] += 1
    return table.get(key, key)


snap = {"source": "heelhardinxveldwerkt.nl", "site": {}, "sectors": [], "companies": [], "vacancies": [], "applications": [],
        "users": [], "alerts": [], "participation_requests": [], "participation_offers": [], "invoices": [], "activities": [], "images": []}

# Site
s = json.loads((src / "site.json").read_text())
credits = s.get("image_credits") or {}
photo_keys = {"hero_image_path": "home_top", "stats_image_path": "home_stats", "employer_image_path": "home_employers",
              "about_image_path": "about", "participation_image_path": "participate"}
photos = {}
for k, target in photo_keys.items():
    path = first_path(s.get(k)) or (credits.get(k) or {}).get("path")
    if path:
        photos[target] = path
        snap["images"].append(path)
partners = []
for p in (s.get("partners") or {}).values():
    logo = first_path(p.get("logo"))
    mail_logo = first_path(p.get("mail_logo"))
    partners.append({"name": p.get("name"), "role": p.get("role"), "description": p.get("text"), "website": p.get("url"),
                     "logo": logo, "mail_logo": mail_logo, "in_footer": bool(p.get("in_footer")), "footer_name": p.get("footer_name")})
    snap["images"] += [x for x in (logo, mail_logo) if x]
kind = (s.get("community") or "het dorp").split()[-1]
snap["site"] = {
    "id": 1, "name": s["name"], "domain": s["domain"], "municipality": s["municipality"], "province": s.get("province"),
    "place_kind": kind, "email": s.get("email"), "mail_from": s.get("mail_from_address"), "phone": s.get("phone"),
    "street": s.get("street"), "postcode": s.get("postal_code"), "city": s.get("city"), "walk_in_hours": s.get("opening_hours"),
    "municipality_contact": s.get("municipality_contact_url"), "brand_color": s.get("brand_color"), "gtm_id": s.get("gtm_id"),
    "logo_path": first_path(s.get("logo_path")), "favicon_path": first_path(s.get("favicon_path")),
    "coat_of_arms_path": first_path(s.get("municipality_logo_path")), "photos": photos, "image_credits": credits,
    "texts": {k: v for k, v in {
        "home_eyebrow": s.get("hero_badge"), "home_heading": s.get("hero_title"), "home_intro": s.get("hero_text"),
        "partners_intro": s.get("partners_intro"), "about_mission": s.get("about_intro"), "footer_text": s.get("footer_text"),
        "footer_collaboration": s.get("collaboration_text")}.items() if v},
    "partners": partners, "jortt_tradename": s.get("jortt_tradename"), "jortt_tradename_id": s.get("jortt_tradename_id"),
}

# Sectoren
for r in load("sectors")["records"].values():
    snap["sectors"].append({"id": to_int(r["id"]), "name": r["name"], "slug": r["slug"]})
sector_ids = {x["id"] for x in snap["sectors"]}

# Vacatures
vac_rows = load("vacancies")
for r in vac_rows["records"].values():
    if not r or "__error" in r:
        continue
    pub, exp = nn(r.get("published_at")), nn(r.get("expires_at"))
    snap["vacancies"].append({
        "id": to_int(r["id"]), "site_id": 1, "company_id": to_int(r.get("company_id")), "sector_id": to_int(r.get("sector_id")),
        "title": r.get("title"), "slug": r.get("slug"), "description": description(r.get("description")),
        "location": nn(r.get("city")) or "Hardinxveld-Giessendam", "remote_possible": bool(nn(r.get("is_remote"))),
        "employment_type": nn(r.get("employment_type")) or "fulltime", "hours_min": to_int(r.get("hours_min")),
        "hours_max": to_int(r.get("hours_max")), "salary_min": to_int(r.get("salary_min")), "salary_max": to_int(r.get("salary_max")),
        "salary_period": nn(r.get("salary_period")) or "maand", "published_at": pub, "closes_at": exp[:10] if exp else None,
        "status": "published" if pub else "draft", "views": to_int(r.get("views_count")) or 0,
        "external_key": nn(r.get("external_key")), "source_url": nn(r.get("source_url")),
        "created_at": nn(r.get("created_at")), "deleted_at": nn(r.get("deleted_at")),
    })
vac_count = Counter(v["company_id"] for v in snap["vacancies"])
vac_sector = {}
for v in snap["vacancies"]:
    vac_sector.setdefault(v["company_id"], Counter())[v["sector_id"]] += 1

# Bedrijven
for r in load("companies")["records"].values():
    if not r or "__error" in r:
        continue
    cid = to_int(r["id"])
    logo = first_path(r.get("logo_path"))
    if logo:
        snap["images"].append(logo)
    sec = vac_sector.get(cid)
    snap["companies"].append({
        "id": cid, "site_id": 1, "name": r.get("name"), "slug": r.get("slug"), "email": nn(r.get("active_email")) or nn(r.get("email")),
        "about": nn(r.get("description")), "website": nn(r.get("website")), "logo_path": logo, "city": nn(r.get("city")) or "Hardinxveld-Giessendam",
        "phone": nn(r.get("phone")), "kvk_number": nn(r.get("kvk_number")), "address": nn(r.get("address_street")),
        "postcode": nn(r.get("address_postal_code")), "billing_street": nn(r.get("address_street")),
        "billing_postcode": nn(r.get("address_postal_code")), "billing_city": nn(r.get("address_city")),
        "latitude": nn(r.get("latitude")), "longitude": nn(r.get("longitude")), "invoice_email": nn(r.get("invoice_email")),
        "origin": "zelf" if nn(r.get("source")) in (None, "self", "zelf", "register", "registratie") else "voorbereid",
        "source": nn(r.get("source")), "source_domain": nn(r.get("source_domain")),
        "invited_at": nn(r.get("invitation_sent_at")), "mail_refused_at": nn(r.get("invitation_failed_at")),
        "invitation_error": nn(r.get("invitation_error")),
        "crm_status": mapv(LEAD, r.get("lead_status"), "lead") or "nieuw", "package": mapv(PLAN, r.get("plan"), "plan"),
        "custom_monthly_price": nn(r.get("custom_monthly_price")), "package_started_at": nn(r.get("onboarded_at")),
        "is_free": bool(nn(r.get("is_free"))), "is_verified": bool(nn(r.get("is_verified"))), "jortt_customer_id": nn(r.get("jortt_customer_id")),
        "sector_id": sec.most_common(1)[0][0] if sec else None, "created_at": nn(r.get("created_at")), "deleted_at": nn(r.get("deleted_at")),
    })

# Sollicitaties
for r in load("applications")["records"].values():
    if not r or "__error" in r:
        continue
    snap["applications"].append({
        "id": to_int(r["id"]), "site_id": 1, "vacancy_id": to_int(r.get("vacancy_id")), "user_id": to_int(r.get("user_id")),
        "name": r.get("name"), "email": r.get("email"), "phone": nn(r.get("phone")), "motivation": nn(r.get("motivation")),
        "cv_path": nn(r.get("cv_path")), "cv_original_name": nn(r.get("cv_original_name")), "status": mapv(APP, r.get("status"), "app") or "new",
        "is_spam": False, "created_at": nn(r.get("created_at")),
    })

# Gebruikers (werkzoekenden en beheerders)
for r in load("users")["records"].values():
    if not r:
        continue
    about = "\n\n".join(x for x in (nn(r.get("cv_summary")), ("Vaardigheden: " + ", ".join(r["skills"])) if isinstance(r.get("skills"), list) and r["skills"] else nn(r.get("skills"))) if x)
    snap["users"].append({
        "id": to_int(r["id"]), "name": r.get("name"), "email": r.get("email"), "role": "admin" if nn(r.get("is_admin")) else "candidate",
        "phone": nn(r.get("phone")), "headline": nn(r.get("headline")), "city": nn(r.get("city")), "about": about or None,
        "cv_path": nn(r.get("cv_path")), "cv_searchable": bool(nn(r.get("cv_database_visible"))), "created_at": nn(r.get("created_at")),
    })

# Vacature-alerts (uit de lijst)
sectors_by_name = {x["name"]: x["id"] for x in snap["sectors"]}
for row in load("vacancy-alerts")["rows"]:
    c = row["cells"]
    if len(c) < 8:
        continue
    snap["alerts"].append({"email": c[1], "site_id": 1, "sector_id": sectors_by_name.get(c[3]), "frequency": "direct" if c[4].lower().startswith("direct") else "wekelijks",
                           "confirmed_at": c[5] if c[5] not in ("", "✗", "Nee") else None, "last_sent_at": None if c[6].startswith("Nog") else c[6], "created_at": c[7]})

# Meedoen
for r in load("participation-requests")["records"].values():
    if r:
        snap["participation_requests"].append({"id": to_int(r["id"]), "site_id": 1, "type": nn(r.get("type")), "name": r.get("name"), "email": nn(r.get("email")),
                                               "phone": nn(r.get("phone")), "hours_per_week": nn(r.get("hours_per_week") or r.get("hours")), "interests": nn(r.get("interests") or r.get("message")),
                                               "status": mapv(REQUEST, r.get("status"), "request") or "new", "notes": nn(r.get("notes")), "user_id": to_int(r.get("user_id")), "created_at": nn(r.get("created_at"))})
for r in load("participation-offers")["records"].values():
    if r:
        snap["participation_offers"].append({"id": to_int(r["id"]), "site_id": 1, "company_id": to_int(r.get("company_id")), "type": nn(r.get("type")),
                                             "name": r.get("name"), "organisation": nn(r.get("organisation")), "email": r.get("email"), "message": r.get("message"),
                                             "status": mapv(OFFER, r.get("status"), "offer") or "new", "notes": nn(r.get("notes")), "created_at": nn(r.get("created_at"))})

# Facturen
for r in load("invoices")["records"].values():
    if not r:
        continue
    vat = float(nn(r.get("vat_rate")) or 21)
    lines = [{"description": l.get("description"), "quantity": float(l.get("quantity") or 1), "unit_price": float(l.get("unit_price") or 0), "vat_rate": vat}
             for l in (r.get("lines") or {}).values()] if isinstance(r.get("lines"), dict) else []
    snap["invoices"].append({
        "id": to_int(r["id"]), "number": nn(r.get("number")), "company_id": to_int(r.get("company_id")), "site_id": 1,
        "credits_invoice_id": to_int(r.get("credited_invoice_id")), "status": mapv(INVOICE, r.get("status"), "invoice") or "concept",
        "invoice_date": nn(r.get("invoice_date")), "due_date": nn(r.get("due_date")), "period_start": nn(r.get("period_start")), "period_end": nn(r.get("period_end")),
        "subtotal": float(nn(r.get("subtotal")) or 0), "vat": float(nn(r.get("vat_amount")) or 0), "total": float(nn(r.get("total")) or 0),
        "notes": nn(r.get("notes")), "mailed_at": nn(r.get("mailed_at")), "reminded_at": nn(r.get("reminded_at")), "jortt_id": nn(r.get("jortt_id")),
        "lines": lines, "created_at": nn(r.get("created_at")),
    })

# Logboek (lijstweergave: Wanneer, Handeling, Wie, Soort, Waarover, Details)
act = load("activities")
heads = act["heads"]
for row in act["rows"]:
    cells = [c for c in row["cells"]]
    # zoek de kolommen op positie van de koppen (eerste cel kan een selectievakje zijn)
    offset = len(cells) - len(heads) - 1 if len(cells) > len(heads) else 0
    vals = dict(zip(heads, cells[offset:offset + len(heads)]))
    when = (vals.get("Wanneer") or "").split("\n")[0].strip()
    snap["activities"].append({"when": when, "event": vals.get("Handeling"), "causer": vals.get("Wie"),
                               "subject_type": vals.get("Soort"), "description": vals.get("Waarover"), "details": vals.get("Details")})

# Logboek is platformbreed: alleen regels over deze site houden
names = {c["name"] for c in snap["companies"]} | {v["title"] for v in snap["vacancies"]} | {a["name"] for a in snap["applications"]} | {u["name"] for u in snap["users"]}
names = {n for n in names if n and len(n) > 3}
dom = snap["site"]["domain"]
before = len(snap["activities"])
snap["activities"] = [a for a in snap["activities"] if (a.get("description") in names) or any(n in (a.get("description") or "") for n in names if len(n) > 8)
                      or dom in (a.get("details") or "") or snap["site"]["name"] in (a.get("description") or "") + (a.get("details") or "")]
print("logboek:", before, "->", len(snap["activities"]), "regels voor deze site")
snap["exportedAt"] = __import__("datetime").datetime.now().isoformat(timespec="minutes")
snap["images"] = sorted(set(i for i in snap["images"] if i))
out.write_text(json.dumps(snap, ensure_ascii=False))
print({k: len(v) for k, v in snap.items() if isinstance(v, list)})
print("onbekende waarden:", dict(unknown))
