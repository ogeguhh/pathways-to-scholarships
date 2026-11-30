import csv
import io
import getpass
import re
import time
from pathlib import Path
from urllib.parse import urlencode
from playwright.sync_api import sync_playwright

BASE = "http://localhost:8888"
results = []

def check(name, condition):
    result = "PASS" if condition else "FAIL"
    results.append((name, result))
    print(f"[{result}] {name}", flush=True)

def login(browser, email, password):
    context = browser.new_context()
    page = context.new_page()

    page.goto(BASE + "/pages/login.php")
    page.locator('[name="email"]').fill(email)
    page.locator('[name="password"]').fill(password)
    page.locator(
        'form button[type="submit"], form input[type="submit"]'
    ).first.click()

    response = page.goto(BASE + "/pages/profile.php")

    if response.status != 200 or email not in page.content():
        raise RuntimeError("Login failed: " + email)

    return context, page

admin_password = getpass.getpass("Administrator password: ")
super_password = getpass.getpass("Super-admin password: ")

with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)

    visitor = browser.new_context()
    public = visitor.new_page()

    # Test malformed search parameters.
    for field in [
        "keyword", "award_min", "award_max",
        "deadline_from", "deadline_to", "sort"
    ]:
        response = public.goto(
            BASE + "/pages/scholarships.php?"
            + urlencode({field + "[]": "invalid"})
        )

        check(
            "Malformed search parameter: " + field,
            response.status == 200
            and "Warning:" not in public.content()
            and "Fatal error:" not in public.content()
        )

    # Verify that submitted markup remains ordinary text.
    marker = '<span id="fp9-security-marker">test</span>'

    response = public.goto(
        BASE + "/pages/scholarships.php?"
        + urlencode({"keyword": marker})
    )

    check(
        "Reflected HTML is escaped",
        response.status == 200
        and public.locator("#fp9-security-marker").count() == 0
        and public.locator('[name="keyword"]').input_value() == marker
    )

    check(
        "Visitor cannot download administrative export",
        visitor.request.get(
            BASE + "/admin/scholarship_export.php",
            max_redirects=0
        ).status in [302, 303, 403]
    )

    admin, page = login(
        browser, "admin@example.test", admin_password
    )

    page.goto(BASE + "/admin/import.php")

    token = page.locator(
        '#scholarshipImportForm [name="csrf_token"]'
    ).input_value()

    template = admin.request.get(
        BASE + "/admin/import_template.php"
    )

    template_text = template.body().decode("utf-8-sig")
    headings = next(csv.reader(io.StringIO(template_text)))

    check(
        "Official template contains 29 columns",
        template.status == 200 and len(headings) == 29
    )

    buffer = io.StringIO()
    csv.writer(buffer).writerow(headings)
    header = buffer.getvalue().encode("utf-8")

    def upload(name, content, csrf=token):
        return admin.request.post(
            BASE + "/admin/import.php",
            multipart={
                "csrf_token": csrf,
                "scholarship_files[]": {
                    "name": name,
                    "mimeType": "text/csv",
                    "buffer": content
                },
                "original_names[]": name
            }
        )

    invalid_cases = [
        ("Invalid extension", "test.txt", header,
         "Server accepts CSV only."),

        ("Binary CSV", "binary.csv", header + b"\x00",
         "Invalid CSV content or headings."),

        ("Invalid UTF-8", "encoding.csv", header + b"\xff",
         "Invalid CSV content or headings."),

        ("Invalid headings", "headings.csv", b"one,two\n",
         "Invalid CSV content or headings."),

        ("Incorrect template", "template.csv",
         (",".join("field" + str(i) for i in range(29))
          + "\n").encode(),
         "Could not process this file.")
    ]

    for label, name, content, expected in invalid_cases:
        response = upload(name, content)

        check(
            label + " rejected",
            expected in response.text()
            and "Files staged successfully:" not in response.text()
        )

    response = upload("csrf.csv", header, "invalid-token")

    check(
        "Upload rejects invalid CSRF token",
        "Invalid form submission" in response.text()
        and "Files staged successfully:" not in response.text()
    )

    response = upload(
        f"FP9_QA_empty_{int(time.time())}.csv", header
    )

    match = re.search(
        r"Review Batch #(\d+)", response.text()
    )

    check(
        "Valid CSV reaches staging",
        response.status == 200
        and "Files staged successfully:" in response.text()
        and match is not None
    )

    if match:
        print("Empty QA batch ID:", match.group(1))

    # Download and parse the actual administrative CSV export.
    export = admin.request.get(
        BASE + "/admin/scholarship_export.php"
    )

    rows = list(csv.reader(
        io.StringIO(export.body().decode("utf-8-sig"))
    ))

    check(
        "Export returns CSV attachment",
        export.status == 200
        and "text/csv" in export.headers.get("content-type", "")
        and "attachment" in export.headers.get(
            "content-disposition", ""
        )
    )

    check(
        "Export preserves official template headings",
        bool(rows) and rows[0] == headings
    )

    check(
        "All exported records contain 29 columns",
        len(rows) > 1
        and all(len(row) == 29 for row in rows)
    )

    check(
        "Export contains no unneutralized formula prefixes",
        all(
            not re.match(r"^[\s\x00-\x1f]*[=+\-@]", cell)
            and not cell.startswith(("\t", "\r", "\n"))
            for row in rows[1:] for cell in row
        )
    )

    print("Exported scholarship records:", len(rows) - 1)

    superadmin, page = login(
        browser, "superadmin@example.test", super_password
    )

    response = page.goto(
        BASE + "/admin/users.php?search[]=invalid"
        "&role[]=invalid&status[]=invalid"
    )

    check(
        "Malformed user filters handled",
        response.status == 200
        and "Fatal error:" not in page.content()
    )

    response = superadmin.request.get(
        BASE + "/admin/reference_data.php?table[]=invalid"
    )

    check(
        "Malformed reference table rejected",
        response.status == 400
    )

    response = superadmin.request.get(
        BASE + "/admin/reference_data.php?table=users"
    )

    check(
        "Unauthorized reference table rejected",
        response.status == 400
    )

    browser.close()

with Path(
    "docs/iteration_9_security_integration.csv"
).open("w", newline="") as file:
    writer = csv.writer(file, lineterminator="\n")
    writer.writerow(["Test", "Result"])
    writer.writerows(results)

passed = sum(result == "PASS" for _, result in results)

print(f"\nFINAL RESULT: {passed}/{len(results)} passed")

raise SystemExit(0 if passed == len(results) else 1)
