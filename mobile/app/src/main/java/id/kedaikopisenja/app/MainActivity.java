package id.kedaikopisenja.app;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.pm.ApplicationInfo;
import android.graphics.Color;
import android.net.Uri;
import android.os.Bundle;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.webkit.JsResult;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;

public class MainActivity extends Activity {
    // WebView memuat website pelanggan; state terpisah menampilkan progres dan kendala koneksi.
    private WebView webView;
    private ProgressBar progressBar;
    private TextView errorMessage;
    private Button retryButton;
    private String appHost;
    private String appPath;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        // Ambil host dan jalur aplikasi dari URL dasar supaya WebView cuma boleh jalan di situs yang ditentukan.
        Uri appBase = Uri.parse(getString(R.string.base_url));
        appHost = appBase.getHost();
        appPath = appBase.getPath() == null ? "" : appBase.getPath();
        while (appPath.endsWith("/") && !appPath.isEmpty()) {
            appPath = appPath.substring(0, appPath.length() - 1);
        }
        // Samain warna bilah atas dan bawah HP dengan warna tema kedai.
        getWindow().setStatusBarColor(Color.rgb(69, 26, 3));
        getWindow().setNavigationBarColor(Color.rgb(69, 26, 3));

        LinearLayout container = new LinearLayout(this);
        container.setOrientation(LinearLayout.VERTICAL);
        container.setBackgroundColor(Color.rgb(250, 250, 249));

        progressBar = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        progressBar.setMax(100);
        container.addView(progressBar, new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                3
        ));

        webView = new WebView(this);
        WebSettings settings = webView.getSettings();
        // JavaScript dan DOM storage dipakai fitur website, tapi akses file dan konten lokal tetap ditutup.
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        CookieManager.getInstance().setAcceptCookie(true);
        webView.setWebViewClient(new CustomerWebViewClient());
        webView.setWebChromeClient(new android.webkit.WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int progress) {
                // Munculin garis progres waktu halaman masih dibuka.
                progressBar.setProgress(progress);
                progressBar.setVisibility(progress < 100 ? View.VISIBLE : View.GONE);
            }

            @Override
            public boolean onJsConfirm(WebView view, String url, String message, JsResult result) {
                // Dialog konfirmasi hanya boleh berasal dari halaman website yang dipercaya.
                if (!isTrustedPage(Uri.parse(url))) {
                    result.cancel();
                    return true;
                }

                new AlertDialog.Builder(MainActivity.this)
                        .setMessage(message)
                        .setPositiveButton("Ya, keluar", (dialog, which) -> result.confirm())
                        .setNegativeButton("Batal", (dialog, which) -> result.cancel())
                        .setOnCancelListener(dialog -> result.cancel())
                        .show();
                return true;
            }
        });
        container.addView(webView, new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                0,
                1
        ));

        errorMessage = new TextView(this);
        errorMessage.setGravity(Gravity.CENTER);
        errorMessage.setTextColor(Color.rgb(68, 64, 60));
        errorMessage.setText("Koneksi ke Kedai Kopi Senja gagal. Periksa internet lalu coba lagi.");
        errorMessage.setVisibility(View.GONE);
        container.addView(errorMessage, new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.WRAP_CONTENT
        ));

        retryButton = new Button(this);
        retryButton.setText("Coba lagi");
        retryButton.setVisibility(View.GONE);
        retryButton.setOnClickListener(view -> webView.loadUrl(getCustomerLoginUrl()));
        container.addView(retryButton, new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.WRAP_CONTENT
        ));

        setContentView(container);
        // Saat HP diputar, halaman WebView tetap dipulihkan. Pertama kali dibuka, langsung tampilkan login pelanggan.
        if (savedInstanceState == null) {
            webView.loadUrl(getCustomerLoginUrl());
        } else {
            webView.restoreState(savedInstanceState);
        }
    }

    @Override
    protected void onSaveInstanceState(Bundle outState) {
        // Simpan riwayat WebView supaya tombol kembali dan halaman sebelumnya nggak hilang.
        webView.saveState(outState);
        super.onSaveInstanceState(outState);
    }

    @Override
    @SuppressWarnings("deprecation")
    public void onBackPressed() {
        // Tombol kembali Android menavigasi riwayat website sebelum menutup Activity.
        if (webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }

    private boolean isTrustedPage(Uri uri) {
        // HTTP cuma boleh buat host yang sudah ditulis di konfigurasi build debug.
        boolean isConfiguredDebugHttp = "http".equalsIgnoreCase(uri.getScheme())
                && appHost != null
                && appHost.equalsIgnoreCase(uri.getHost())
                && uri.getPort() == 8000
                && (getApplicationInfo().flags & ApplicationInfo.FLAG_DEBUGGABLE) != 0;
        String path = uri.getPath();
        return ("https".equalsIgnoreCase(uri.getScheme()) || isConfiguredDebugHttp)
                && appHost != null
                && appHost.equalsIgnoreCase(uri.getHost())
                && (appPath.isEmpty()
                    || appPath.equals(path)
                    || (path != null && path.startsWith(appPath + "/")));
    }

    private String getCustomerLoginUrl() {
        // Pastikan URL dasar tidak berakhiran garis miring ganda sebelum menambah rute login.
        String baseUrl = getString(R.string.base_url);
        while (baseUrl.endsWith("/")) {
            baseUrl = baseUrl.substring(0, baseUrl.length() - 1);
        }
        return baseUrl + "/pelanggan/login";
    }

    private final class CustomerWebViewClient extends WebViewClient {
        @Override
        public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
            // Tolak navigasi ke situs atau jalur yang bukan milik website pelanggan.
            return !isTrustedPage(request.getUrl());
        }

        @Override
        public boolean shouldOverrideUrlLoading(WebView view, String url) {
            return !isTrustedPage(Uri.parse(url));
        }

        @Override
        public void onPageStarted(WebView view, String url, android.graphics.Bitmap favicon) {
            // Sembunyikan pesan gangguan ketika halaman baru mulai dimuat.
            errorMessage.setVisibility(View.GONE);
            retryButton.setVisibility(View.GONE);
        }

        @Override
        public void onReceivedError(
                WebView view,
                WebResourceRequest request,
                WebResourceError error
        ) {
            // Tampilkan pesan dan tombol ulang hanya untuk kegagalan halaman utama, bukan aset kecil.
            if (request.isForMainFrame()) {
                errorMessage.setVisibility(View.VISIBLE);
                retryButton.setVisibility(View.VISIBLE);
            }
        }
    }
}
