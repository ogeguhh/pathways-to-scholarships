import csv
import json
import getpass
from pathlib import Path
from playwright.sync_api import sync_playwright

BASE = "http://localhost:8888"
AXE = "/tmp/pathways-axe.min.js"
DOCS = Path("docs")
DOCS.mkdir(exist_ok=True)

WIDTHS = [375, 768, 1280]

PUBLIC = [
    "/index.php",
    "/pages/about.php",
    "/pages/contact.php",
    "/pages/faq.php",
    "/pages/login.php",
    "/pages/register.php",
    "/pages/scholarships.php",
    "/pages/scholarship_detail.php?id=7",
    "/pages/scholarship_facts.php",
]

ACCOUNT = [
    "/pages/profile.php",
    "/pages/change_password.php",
    "/pages/logout.php",
]

FAMILY = [
    "/pages/student_profiles.php",
    "/pages/my_matches.php",
    "/pages/saved_scholarships.php",
    "/pages/upcoming_deadlines.php",
]

ADMIN = [
    "/admin/dashboard.php",
    "/admin/coverage_report.php",
    "/admin/data_quality.php",
    "/admin/import.php",
    "/admin/import_history.php",
    "/admin/import_validation.php?batch_id=1",
    "/admin/providers.php",
    "/admin/provider_form.php?id=17",
    "/admin/provider_merge.php?source_id=17",
    "/admin/scholarships.php",
    "/admin/scholarship_form.php",
    "/admin/scholarship_form.php?id=7",
    "/admin/scholarship_view.php?id=7",
]

SUPER = [
    "/admin/audit_log.php",
    "/admin/reference_data.php",
    "/admin/reference_form.php?table=states",
    "/admin/reference_form.php?table=states&id=1",
    "/admin/users.php",
    "/admin/user_form.php",
    "/admin/user_form.php?id=3",
    "/admin/user_reset_password.php?id=3",
]

ROLES = {
    "Visitor": (None, PUBLIC),
    "Student": (
        "student@example.test",
        ACCOUNT + FAMILY + [
            "/pages/student_profile_form.php?id=1",
            "/pages/scholarships.php",
            "/pages/scholarship_detail.php?id=7",
        ]
    ),
    "Parent": (
        "parent@example.test",
        ACCOUNT + FAMILY + [
            "/pages/student_profile_form.php",
            "/pages/student_profile_form.php?id=2",
            "/pages/parent_dashboard.php",
            "/pages/scholarships.php",
            "/pages/scholarship_detail.php?id=7",
        ]
    ),
    "Administrator": (
        "admin@example.test",
        ACCOUNT + ADMIN
    ),
    "Super-admin": (
        "superadmin@example.test",
        ACCOUNT + ADMIN + SUPER
    ),
}

passwords = {}

for role, (email, routes) in ROLES.items():
    if email:
        passwords[role] = getpass.getpass(
            f"Enter {role} password: "
        )

results = []
details = []

total = sum(len(routes) for _, routes in ROLES.values()) * len(WIDTHS)
completed = 0

with sync_playwright() as playwright:

    browser = playwright.chromium.launch(headless=True)

    for role, (email, routes) in ROLES.items():

        context = browser.new_context(
            viewport={"width": 1280, "height": 900}
        )

        page = context.new_page()

        if email:
            page.goto(BASE + "/pages/login.php")

            page.locator('input[name="email"]').fill(email)
            page.locator('input[name="password"]').fill(
                passwords[role]
            )

            page.locator(
                'form button[type="submit"], form input[type="submit"]'
            ).first.click()

            page.wait_for_load_state("domcontentloaded")

            response = page.goto(BASE + "/pages/profile.php")

            if (
                response.status != 200
                or "/pages/login.php" in page.url
                or email not in page.content()
            ):
                raise RuntimeError(f"{role} login failed")

            print(f"\n{role} login verified.")

        errors = []
        resources = []

        page.on(
            "pageerror",
            lambda error: errors.append(str(error))
        )

        def resource_response(response):
            if response.status >= 400:
                resources.append(
                    f"{response.status} {response.url}"
                )

        page.on("response", resource_response)

        page.on(
            "requestfailed",
            lambda request: resources.append(
                f"FAILED {request.url}: {request.failure}"
            )
        )

        for route in routes:
            for width in WIDTHS:

                errors.clear()
                resources.clear()
                completed += 1

                row = {
                    "role": role,
                    "page": route,
                    "width": width,
                    "http": "",
                    "overflow_px": "",
                    "axe_violations": "",
                    "keyboard_focus": "",
                    "js_errors": "",
                    "resource_errors": "",
                    "result": "ERROR",
                }

                detail = {
                    "role": role,
                    "page": route,
                    "width": width,
                }

                try:
                    page.set_viewport_size({
                        "width": width,
                        "height": 900
                    })

                    response = page.goto(
                        BASE + route,
                        wait_until="load",
                        timeout=45000
                    )

                    row["http"] = response.status

                    if response.status != 200:
                        raise RuntimeError(
                            f"Unexpected HTTP {response.status}"
                        )

                    expected_path = route.split("?")[0]

                    if (
                        page.url.split("?")[0]
                        != BASE + expected_path
                    ):
                        raise RuntimeError(
                            "Unexpected redirect: " + page.url
                        )

                    page.wait_for_timeout(350)

                    layout = page.evaluate("""
                        () => {
                            const root = document.documentElement;
                            const width = root.clientWidth;

                            return {
                                overflow: Math.max(
                                    0,
                                    root.scrollWidth - width
                                ),
                                offenders: Array.from(
                                    document.querySelectorAll('body *')
                                ).filter(el => {
                                    const r = el.getBoundingClientRect();
                                    const parent = el.closest(
                                        '.table-responsive'
                                    );

                                    return r.width > 0 &&
                                        r.right > width + 2 &&
                                        !parent;
                                }).slice(0, 15).map(el => ({
                                    tag: el.tagName,
                                    id: el.id,
                                    className: String(el.className)
                                }))
                            };
                        }
                    """)

                    row["overflow_px"] = layout["overflow"]
                    detail["layout"] = layout

                    page.add_script_tag(path=AXE)

                    audit = page.evaluate("""
                        async () => await axe.run(document, {
                            runOnly: {
                                type: 'tag',
                                values: [
                                    'wcag2a',
                                    'wcag2aa',
                                    'wcag21a',
                                    'wcag21aa'
                                ]
                            }
                        })
                    """)

                    violations = audit["violations"]

                    row["axe_violations"] = len(violations)

                    detail["violations"] = [
                        {
                            "id": v["id"],
                            "impact": v["impact"],
                            "description": v["description"],
                            "nodes": [
                                {
                                    "target": n["target"],
                                    "html": n["html"],
                                    "summary": n.get(
                                        "failureSummary", ""
                                    )
                                }
                                for n in v["nodes"]
                            ]
                        }
                        for v in violations
                    ]

                    detail["incomplete_rules"] = [
                        v["id"] for v in audit["incomplete"]
                    ]

                    page.keyboard.press("Tab")

                    focus = page.evaluate("""
                        () => {
                            const el = document.activeElement;

                            return !!el &&
                                el !== document.body &&
                                el !== document.documentElement &&
                                el.getBoundingClientRect().width > 0;
                        }
                    """)

                    row["keyboard_focus"] = (
                        "PASS" if focus else "FAIL"
                    )

                    row["js_errors"] = len(errors)
                    row["resource_errors"] = len(resources)

                    passed = (
                        layout["overflow"] <= 1
                        and not violations
                        and focus
                        and not errors
                        and not resources
                    )

                    row["result"] = (
                        "PASS" if passed else "REVIEW"
                    )

                except Exception as error:
                    detail["error"] = str(error)

                detail["javascript_errors"] = list(errors)
                detail["resource_errors"] = list(resources)

                results.append(row)
                details.append(detail)

                print(
                    f"[{row['result']}] "
                    f"{completed}/{total} "
                    f"{role} {width}px {route} "
                    f"overflow={row['overflow_px']} "
                    f"axe={row['axe_violations']}",
                    flush=True
                )

        context.close()

    browser.close()

csv_path = DOCS / "iteration_10_browser_audit.csv"

with csv_path.open("w", newline="", encoding="utf-8") as file:
    writer = csv.DictWriter(
        file,
        fieldnames=list(results[0]),
        lineterminator="\n"
    )
    writer.writeheader()
    writer.writerows(results)

json_path = DOCS / "iteration_10_browser_findings.json"

json_path.write_text(
    json.dumps(details, indent=2),
    encoding="utf-8"
)

print("\n===== BROWSER AUDIT SUMMARY =====")
print("Total checks:", len(results))
print("Passed:", sum(r["result"] == "PASS" for r in results))
print("Review:", sum(r["result"] == "REVIEW" for r in results))
print("Errors:", sum(r["result"] == "ERROR" for r in results))

for width in WIDTHS:
    rows = [r for r in results if r["width"] == width]

    print(
        f"{width}px:",
        sum(r["result"] == "PASS" for r in rows),
        "/",
        len(rows),
        "passed"
    )

print("\nReports:")
print(csv_path)
print(json_path)
