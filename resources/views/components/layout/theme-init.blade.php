<meta name="color-scheme" content="light dark">
<link rel="icon" type="image/svg+xml" href="{{ asset('brand/favicon.svg') }}">
<script>
    try {
        const preference = localStorage.getItem('theme') ?? localStorage.getItem('cv-color-scheme');
        const dark = preference === 'dark' || (preference === null && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.dataset.bsTheme = dark ? 'dark' : 'light';
    } catch {
        document.documentElement.dataset.bsTheme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
</script>
