@if ($placement === 'background')
    <svg class="auth-aurora auth-aurora-background" aria-hidden="true" focusable="false" viewBox="0 0 1760 235" preserveAspectRatio="none">
        <defs>
            <linearGradient id="login-aurora-horizon" x2="100%" y2="100%">
                <stop class="auth-stop-pastel" stop-opacity=".08"/>
                <stop class="auth-stop-ice" offset=".56" stop-opacity=".85"/>
                <stop class="auth-stop-soft" offset="1" stop-opacity=".42"/>
            </linearGradient>
            <radialGradient id="login-aurora-glow" cx="58%" cy="94%" r="85%">
                <stop class="auth-stop-turquoise" stop-opacity=".83"/>
                <stop class="auth-stop-soft" offset=".55" stop-opacity=".55"/>
                <stop class="auth-stop-ice" offset="1" stop-opacity=".22"/>
            </radialGradient>
        </defs>
        <path fill="url(#login-aurora-horizon)" d="M-40 169C157 142 272 245 460 179S700 132 888 183 1120 125 1290 111 1552 149 1800 60V260H-40Z"/>
        <path fill="url(#login-aurora-glow)" d="M-40 205C167 174 266 264 467 219S695 216 813 233 1032 142 1221 161 1471 220 1800 139V260H-40Z"/>
        <path class="auth-wave-ice" fill-opacity=".37" d="M-40 229C203 247 317 208 471 177S682 171 812 205 1036 241 1185 206 1445 147 1587 176 1692 210 1800 189V260H-40Z"/>
    </svg>
@elseif ($placement === 'top')
    <svg class="auth-aurora auth-aurora-top" aria-hidden="true" focusable="false" viewBox="0 0 630 222" preserveAspectRatio="none">
        <defs>
            <linearGradient id="login-aurora-crest" x2="96%" y2="66%">
                <stop class="auth-stop-ice" stop-opacity=".04"/>
                <stop class="auth-stop-pastel" offset=".45" stop-opacity=".61"/>
                <stop class="auth-stop-soft" offset="1" stop-opacity=".62"/>
            </linearGradient>
            <linearGradient id="login-aurora-ribbon" x2="92%" y2="80%">
                <stop class="auth-stop-ice" stop-opacity=".02"/>
                <stop class="auth-stop-soft" offset=".68" stop-opacity=".77"/>
                <stop class="auth-stop-turquoise" offset="1" stop-opacity=".72"/>
            </linearGradient>
        </defs>
        <path fill="url(#login-aurora-crest)" d="M-30 11C104-19 241 26 348 102S527 166 660 100V165C529 213 415 160 306 98S108 7-30 30Z"/>
        <path fill="url(#login-aurora-ribbon)" d="M-30 23C119-4 225 32 350 111S547 200 660 156V190C531 229 401 184 290 112S96 23-30 40Z"/>
        <path class="auth-wave-ice" fill-opacity=".35" d="M96 31C204 38 295 67 387 117S537 158 660 106V128C548 177 468 165 377 129S204 49 96 31Z"/>
    </svg>
@else
    <svg class="auth-aurora auth-aurora-base" aria-hidden="true" focusable="false" viewBox="0 0 700 135" preserveAspectRatio="none">
        <defs>
            <linearGradient id="login-aurora-shore" x2="100%" y2="0%">
                <stop class="auth-stop-soft" stop-opacity=".47"/>
                <stop class="auth-stop-pastel" offset=".42" stop-opacity=".57"/>
                <stop class="auth-stop-soft" offset=".76" stop-opacity=".8"/>
                <stop class="auth-stop-pastel" offset="1" stop-opacity=".47"/>
            </linearGradient>
            <radialGradient id="login-aurora-surf" cx="47%" cy="3%" r="80%">
                <stop class="auth-stop-turquoise" stop-opacity=".52"/>
                <stop class="auth-stop-soft" offset=".49" stop-opacity=".65"/>
                <stop class="auth-stop-ice" offset="1" stop-opacity=".42"/>
            </radialGradient>
        </defs>
        <path fill="url(#login-aurora-shore)" d="M-24 62C101 18 158 75 260 108S435 64 537 28 660 21 724 31V153H-24Z"/>
        <path fill="url(#login-aurora-surf)" d="M-24 124C111 61 160 102 278 117S459 97 563 61 663 50 724 51V153H-24Z"/>
        <path class="auth-wave-ice" fill-opacity=".52" d="M-24 139C80 115 144 112 231 125S391 149 510 104 650 62 724 68V153H-24Z"/>
    </svg>
@endif
