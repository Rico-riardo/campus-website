// ========================================
// KONFIGURASI API
// ========================================
const API_URL = "api";

// Variabel Global
let pendingRegistrationData = null;
let otpTimerInterval = null;

// Paksa Scroll ke Atas saat Refresh
if ('scrollRestoration' in history) {
  history.scrollRestoration = 'manual';
}
window.onload = function() {
  window.scrollTo(0, 0);
}

// ========================================
// 1. LOAD BERITA (DENGAN GAMBAR & IKON)
// ========================================
async function loadNews() {
  try {
    const response = await fetch(`${API_URL}/get_news.php`);
    if (!response.ok) throw new Error("Server Error");
    
    const data = await response.json();
    const newsContainer = document.getElementById("newsContainer");
    newsContainer.innerHTML = "";

    if (data.length === 0) {
      newsContainer.innerHTML = '<p class="loading">Belum ada berita</p>';
      return;
    }

    data.forEach((news) => {
      const newsCard = document.createElement("div");
      newsCard.className = "news-card";
      newsCard.setAttribute("data-aos", "fade-up"); // Tambah animasi di JS juga

      // Gunakan gambar random berkualitas jika tidak ada icon
      const imageSrc = news.icon ? news.icon : `https://picsum.photos/seed/${news.id + 123}/400/200`;
      
      // Cek apakah itu tag HTML (ikon) atau URL gambar
      const imageDisplay = imageSrc.includes('<') 
          ? `<div class="news-image-icon">${imageSrc}</div>` 
          : `<img src="${imageSrc}" style="width:100%; height:200px; object-fit:cover;" alt="Berita">`;

      newsCard.innerHTML = `
        ${imageDisplay}
        <div class="news-content">
          <div class="news-date"><i class="ph-bold ph-calendar-blank"></i> ${formatDate(news.date)}</div>
          <h3>${news.title}</h3>
          <p>${news.content}</p>
        </div>
      `;
      newsContainer.appendChild(newsCard);
    });
  } catch (error) {
    console.error("Error loading news:", error);
    document.getElementById("newsContainer").innerHTML = '<p class="loading">Gagal memuat berita.</p>';
  }
}

// ========================================
// 2. HANDLE FORM SUBMISSION (KIRIM OTP)
// ========================================
document.getElementById("registrationForm").addEventListener("submit", async function (e) {
    e.preventDefault();

    const formData = {
      nama: this.nama.value,
      email: this.email.value,
      telepon: this.telepon.value,
      prodi: this.prodi.value,
      alamat: this.alamat.value,
    };

    pendingRegistrationData = formData;

    // UI Loading
    const spinner = document.getElementById("loadingSpinner");
    const submitBtn = this.querySelector(".submit-btn");
    spinner.style.display = "block";
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="ph-bold ph-spinner ph-spin"></i> Mengirim OTP...';

    try {
      const response = await fetch(`${API_URL}/send_otp.php`, {
        method: "POST",
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: formData.email, nama: formData.nama }),
      });

      const result = await response.json();

      if (result.success) {
        // Tampilkan Modal OTP
        document.getElementById("otpEmail").textContent = formData.email;
        document.getElementById("otpModal").classList.add("active");
        startOTPTimer(300);
        document.querySelector('.otp-input[data-index="0"]').focus();
      } else {
        alert("❌ Gagal mengirim OTP: " + result.message);
      }
    } catch (error) {
      console.error("Error:", error);
      alert("❌ Terjadi kesalahan koneksi.");
    } finally {
      spinner.style.display = "none";
      submitBtn.disabled = false;
      submitBtn.textContent = "Kirim Pendaftaran";
    }
});

// ========================================
// 3. LOGIKA INPUT OTP & TIMER
// ========================================
document.querySelectorAll('.otp-input').forEach((input, index) => {
  input.addEventListener('input', function(e) {
    this.value = this.value.replace(/[^0-9]/g, '');
    if (this.value.length === 1 && index < 5) {
      document.querySelector(`.otp-input[data-index="${index + 1}"]`).focus();
    }
  });
  input.addEventListener('keydown', function(e) {
    if (e.key === 'Backspace' && this.value === '' && index > 0) {
      document.querySelector(`.otp-input[data-index="${index - 1}"]`).focus();
    }
  });
});

function startOTPTimer(seconds) {
  let timeLeft = seconds;
  const timerElement = document.getElementById('otpTimer');
  if (otpTimerInterval) clearInterval(otpTimerInterval);
  
  otpTimerInterval = setInterval(() => {
    const minutes = Math.floor(timeLeft / 60);
    const secs = timeLeft % 60;
    timerElement.textContent = `Kode berlaku: ${minutes}:${secs.toString().padStart(2, '0')}`;
    if (timeLeft <= 0) {
      clearInterval(otpTimerInterval);
      timerElement.textContent = 'Kode OTP telah kadaluarsa!';
    }
    timeLeft--;
  }, 1000);
}

// ========================================
// 4. VERIFIKASI OTP
// ========================================
async function verifyOTP() {
  let otpValue = '';
  document.querySelectorAll('.otp-input').forEach(input => { otpValue += input.value; });

  if (otpValue.length !== 6) { alert('⚠️ Mohon isi 6 digit kode OTP'); return; }

  const verifyBtn = document.querySelector('.otp-btn-verify');
  const originalText = verifyBtn.innerHTML;
  verifyBtn.disabled = true;
  verifyBtn.innerHTML = '<i class="ph-bold ph-spinner ph-spin"></i> Memverifikasi...';

  try {
    const response = await fetch(`${API_URL}/verify_otp.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: pendingRegistrationData.email, otp: otpValue }),
    });

    const result = await response.json();

    if (result.success) {
      await completeRegistration(); // Simpan ke DB
    } else {
      alert('❌ ' + result.message);
      verifyBtn.disabled = false;
      verifyBtn.innerHTML = originalText;
      document.querySelectorAll('.otp-input').forEach(inp => inp.value = '');
      document.querySelector('.otp-input[data-index="0"]').focus();
    }
  } catch (error) {
    console.error('Error:', error);
    alert('❌ Terjadi kesalahan saat verifikasi.');
    verifyBtn.disabled = false;
    verifyBtn.innerHTML = originalText;
  }
}

// ========================================
// 5. SIMPAN DATA & TAMPILKAN BUKTI (PENTING)
// ========================================
async function completeRegistration() {
    try {
        const response = await fetch(`${API_URL}/register.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(pendingRegistrationData)
        });
        
        const result = await response.json();
        if(result.success) {
            // Tutup Modal
            document.getElementById('otpModal').classList.remove('active');
            clearInterval(otpTimerInterval);

            // Tampilkan Pesan Sukses dengan Tombol Cetak
            const successMsg = document.getElementById('successMessage');
            successMsg.style.display = 'block';
            
            // INI BAGIAN PESAN SUKSES YANG BARU (DENGAN TOMBOL CETAK)
            successMsg.innerHTML = `
                <div style="text-align: center;">
                    <i class="ph-fill ph-check-circle" style="font-size: 4rem; color: white; margin-bottom: 10px;"></i><br>
                    <h3 style="margin-bottom: 0.5rem; font-family:'Poppins';">Pendaftaran Berhasil!</h3>
                    <p>Terima kasih <b>${pendingRegistrationData.nama}</b>, data Anda telah kami terima.</p>
                    
                    <button onclick="printRegistrationProof()" style="margin-top: 1.5rem; background: white; color: #065f46; border: none; padding: 12px 25px; border-radius: 50px; font-weight: bold; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); transition: 0.3s;">
                        <i class="ph-bold ph-printer" style="font-size: 1.2rem;"></i> Cetak Bukti Pendaftaran
                    </button>
                </div>
            `;

            document.getElementById('registrationForm').reset();
            window.scrollTo({ top: document.getElementById('registration').offsetTop - 100, behavior: 'smooth' });
            
        } else {
            alert("Gagal menyimpan data: " + result.message);
            document.querySelector('.otp-btn-verify').disabled = false;
            document.querySelector('.otp-btn-verify').textContent = 'Verifikasi';
        }
    } catch(e) {
        console.error(e);
        alert("Gagal menyimpan data pendaftaran.");
    }
}

// ========================================
// 6. FUNGSI CETAK KARTU (PDF)
// ========================================
function printRegistrationProof() {
    if (!pendingRegistrationData) return;

    const printWindow = window.open('', '', 'width=800,height=600');
    const dateNow = new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

    const cardDesign = `
        <html>
        <head>
            <title>Bukti Pendaftaran - ${pendingRegistrationData.nama}</title>
            <style>
                body { font-family: 'Segoe UI', sans-serif; padding: 40px; text-align: center; background: #f8fafc; -webkit-print-color-adjust: exact; }
                .card { background: white; border: 1px solid #e2e8f0; padding: 40px; max-width: 600px; margin: 0 auto; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); position: relative; overflow: hidden; }
                .header { border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; margin-bottom: 30px; }
                .header h1 { color: #1e40af; margin: 0; font-size: 24px; text-transform: uppercase; letter-spacing: 1px; }
                .header p { color: #64748b; margin: 5px 0 0; font-size: 14px; }
                .content { text-align: left; line-height: 2; font-size: 16px; color: #334155; }
                .row { display: flex; border-bottom: 1px dashed #e2e8f0; padding: 8px 0; }
                .label { font-weight: 600; width: 180px; color: #64748b; }
                .value { font-weight: 500; flex: 1; color: #0f172a; }
                .stamp { position: absolute; top: 150px; right: 40px; border: 3px solid #22c55e; color: #22c55e; font-weight: 900; font-size: 20px; padding: 10px 20px; text-transform: uppercase; transform: rotate(-15deg); opacity: 0.8; border-radius: 8px; letter-spacing: 2px; }
                .footer { margin-top: 40px; font-size: 12px; color: #94a3b8; }
                @media print { body { background: white; } .card { box-shadow: none; border: 2px solid #1e40af; } }
            </style>
        </head>
        <body>
            <div class="card">
                <div class="header">
                    <h1>Universitas Digital Indonesia</h1>
                    <p>Kartu Bukti Pendaftaran Mahasiswa Baru</p>
                </div>
                
                <div class="stamp">LUNAS / VERIFIED</div>

                <div class="content">
                    <div class="row"><span class="label">Nama Lengkap</span> <span class="value">: ${pendingRegistrationData.nama}</span></div>
                    <div class="row"><span class="label">Email</span> <span class="value">: ${pendingRegistrationData.email}</span></div>
                    <div class="row"><span class="label">No. Telepon</span> <span class="value">: ${pendingRegistrationData.telepon}</span></div>
                    <div class="row"><span class="label">Program Studi</span> <span class="value">: <strong>${pendingRegistrationData.prodi}</strong></span></div>
                    <div class="row"><span class="label">Tanggal Daftar</span> <span class="value">: ${dateNow}</span></div>
                </div>

                <div class="footer">
                    Simpan bukti ini sebagai syarat daftar ulang.<br>
                    Dicetak otomatis oleh sistem pada ${new Date().toLocaleString('id-ID')}
                </div>
            </div>
            <script>
                window.onload = function() { window.print(); }
            <\/script>
        </body>
        </html>
    `;

    printWindow.document.write(cardDesign);
    printWindow.document.close();
}

// ========================================
// UTILS
// ========================================
function toggleMenu() { document.getElementById("navLinks").classList.toggle("active"); }
function formatDate(dateString) {
  return new Date(dateString).toLocaleDateString("id-ID", { year: "numeric", month: "long", day: "numeric" });
}
document.addEventListener("DOMContentLoaded", () => { loadNews(); });

async function resendOTP() { /* Fungsi resend sama seperti sebelumnya */ }