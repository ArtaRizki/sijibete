package id.sekolah.cbt.cbt_sekolah_mobile

import android.os.Bundle
import android.view.WindowManager
import io.flutter.embedding.android.FlutterActivity

class MainActivity : FlutterActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // Blokir screenshot & screen recording selama aplikasi CBT berjalan
        window.addFlags(WindowManager.LayoutParams.FLAG_SECURE)
    }
}
