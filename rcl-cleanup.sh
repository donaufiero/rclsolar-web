#!/bin/bash
# RCL website cleanup: removes files nothing on the site references.
# Run from the site root (the folder with index.php). Uses `git rm`, so every
# deletion shows up in one commit and can be undone with `git revert`.
# Review, then run:  bash rcl-cleanup.sh   and commit the result.
set -e
# del: git rm if tracked, plain rm if not (some files were never committed)
del() { git rm -rqf --ignore-unmatch -- "$@" >/dev/null; rm -rf -- "$@"; }
[ -f index.php ] && [ -d includes ] || { echo "Run this from the site root"; exit 1; }

# ---------------------------------------------------------------------------
# 1. SECURITY: public files that should not be on a web server
# ---------------------------------------------------------------------------
del steve.MSI                        # 2.7 MB Windows installer, downloadable by anyone
del bat/                            # web-template leftovers: rd-mailform.php is a public mail
                                           # script (spam relay risk), plus rd-search and twitter_api.
                                           # The site's forms use includes/functions.php -> mail(), not this.

# ---------------------------------------------------------------------------
# 2. Old copies of PHP files (nothing includes these; the live versions are in includes/)
#    Root-level copies are also reachable by URL, which runs stale form-handling code.
# ---------------------------------------------------------------------------
del header.php footerForm.php homePageForm.php referralForm.php specialistForm.php
del specialist.php~ .htaccess~
del includes/functions_bkp.php includes/functions.php~ includes/db_bkp.php
del includes/homePageFormBKP.php includes/homePageForm.php~ includes/specialistForm_BKP.php
del includes/homeAgents.php includes/testimonials.php   # template sections, never included

# ---------------------------------------------------------------------------
# 3. Homepage video section (2Column.php is commented out in index.php)
#    ~147 MB of video. If they ever want the videos back, they're in git history.
# ---------------------------------------------------------------------------
del includes/2Column.php includes/homeLeftVideo.php includes/homeRightVideo.php includes/homeVideos.php
del video/
sed -i "/2Column.php/d; /popularCategories.php/d" index.php     # drop the two dead commented-out include lines

# ---------------------------------------------------------------------------
# 4. Stylesheets: only css/style_dec2023.css is loaded (includes/head.php).
#    style.css is byte-for-byte the same file; the 2023 ones are older variants.
# ---------------------------------------------------------------------------
del css/style.css css/style_2023.css css/style_2023dec.css
del fonts/FontAwesome.otf fonts/MaterialIcons-Regular.ijmap   # the CSS loads the woff/ttf versions

# ---------------------------------------------------------------------------
# 5. Images not referenced by any page, include, stylesheet, script, or database row
#    (gallery/ is loaded by folder, so none of it is touched)
# ---------------------------------------------------------------------------
del images/3Gens.jpg
del images/DEC.jpg
del images/RCL_family.jpg
del images/RCL_family.webp
del images/RCL_slide-2.jpg
del images/RCL_slide-3.jpg
del images/RCL_slide-4.jpg
del images/RCL_slide_1.jpg
del images/RCL_slide_2
del images/RCL_slide_2.jpg
del images/RCL_slide_2.webp
del images/RCL_slide_3
del images/RCL_slide_3.jpg
del images/RCL_slide_3.webp
del images/VFW-belle-plain.jpg
del images/VFW-belle-plain.webp
del images/Web_Logo_header_100.png
del images/_blank.png
del images/all.jpg
del images/bg-clients.jpg
del images/elements-1.jpg
del images/headshots/Bob-and-Mae-LaRoy2-e1456506778889.png
del images/headshots/Cody_Goss2023.jpg
del images/headshots/Cody_Goss2023_new.jpg
del images/headshots/Jessica-Shaak.jpg
del images/headshots/Omar_Miles_headshot1.jpg
del images/headshots/billm_headshot-320
del images/headshots/billm_headshot-320.jxl
del images/headshots/bob-and-mae-320.jpg
del images/headshots/bob-and-mae-laroy-200
del images/headshots/bob-and-mae-laroy-200.jpg
del images/headshots/buddya_headshot-320.jpg
del images/headshots/buddya_thumb.jpg
del images/headshots/clifforb_headshot-320.jpg
del images/headshots/codyg_headshot-320.jpg
del images/headshots/codyg_thumb.jpg
del images/headshots/jefff_headshot-320.jpg
del images/headshots/jefff_thumb.jpg
del images/headshots/jesss_thumbOLD.jpg
del images/headshots/jimm_headshot-320.jpg
del images/headshots/joeg_headshot-320.jpg
del images/headshots/joeg_thumb.jpg
del images/headshots/johnnyw_headshot-320.jpg
del images/headshots/johnnyw_thumb.jpg
del images/headshots/johnw_headshot-320.jpg
del images/headshots/johnw_thumb.jpg
del images/headshots/kelly_headshot-320.jpg
del images/headshots/kelly_thumb.jpg
del images/headshots/kylel_headshot-320.jpg
del images/headshots/kylel_thumb.jpg
del images/headshots/lorit_headshot-320.jpg
del images/headshots/lorit_thumb.jpg
del images/headshots/marlynl_headshot-320.jpg
del images/headshots/marlynl_thumb.jpg
del images/headshots/mikey_headshot-320.jpg
del images/headshots/nicole_headshot-320.jpg
del images/headshots/nicoleb_headshot-320.jpg
del images/headshots/nicoleb_thumb.jpg
del images/headshots/paull_headshot-320.jpg
del images/headshots/paull_thumb.jpg
del images/headshots/rayr_headshot-320.jpg
del images/headshots/rayr_thumb.jpg
del images/headshots/rich_headshot.JPG
del images/headshots/stevent_headshot-320.jpg
del images/headshots/stevent_thumb.jpg
del images/headshots/terryb_headshot-320.jpg
del images/headshots/terryb_thumb.jpg
del images/headshots/tinaetherton_headshot.jpg
del images/home-mid.webp
del images/howsolarworks.jpg
del images/logo-2.png
del images/rcl_25.jpg
del images/recents/recent-1.jpg
del images/recents/recent-2.jpg
del images/recents/recent-21.jpg
del images/recents/recent-3.jpg
del images/recents/recent-4.jpg
del images/recents/recent-41.jpg
del images/recents/recent-5.jpg
del images/recents/recent-6.jpg
del images/recents/recent-7.jpg
del images/signon.jpg
del images/silent.jpg
del images/the-solar-sales-process.jpg
del images/winslow_baptist_church.webp

echo "Done. Review with: git status   then commit."
