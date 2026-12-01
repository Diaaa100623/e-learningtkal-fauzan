function switchGame(n) {
    for (let i = 1; i <= 4; i++) {
        let box = document.getElementById('gameBox' + i);
        let btn = document.getElementById('btnCard' + i);
        if(box) box.classList.add('hidden');
        if(btn) btn.classList.remove('active-card');
    }
    let targetBox = document.getElementById('gameBox' + n);
    let targetBtn = document.getElementById('btnCard' + n);
    if(targetBox) targetBox.classList.remove('hidden');
    if(targetBtn) targetBtn.classList.add('active-card');

    if (n !== 4 && typeof carGameInterval !== 'undefined' && carGameInterval) {
        clearInterval(carGameInterval);
        carGameRunning = false;
    }
    if (n === 1 && typeof resetGameGambar === 'function') resetGameGambar();
    if (n === 2 && typeof initBalonGame === 'function') initBalonGame();
    if (n === 3 && typeof initHurufGame === 'function') initHurufGame();
}

const bankGambar = [
    { kategori: 'Hewan', items: [
        { nama: 'Kucing', icon: '🐱' }, { nama: 'Bebek', icon: '🦆' }, { nama: 'Sapi', icon: '🐮' },
        { nama: 'Kelinci', icon: '🐰' }, { nama: 'Gajah', icon: '🐘' }, { nama: 'Singa', icon: '🦁' }
    ]},
    { kategori: 'Buah-buahan', items: [
        { nama: 'Apel', icon: '🍎' }, { nama: 'Pisang', icon: '🍌' }, { nama: 'Semangka', icon: '🍉' },
        { nama: 'Anggur', icon: '🍇' }, { nama: 'Stroberi', icon: '🍓' }, { nama: 'Jeruk', icon: '🍊' }
    ]},
    { kategori: 'Kendaraan', items: [
        { nama: 'Mobil', icon: '🚗' }, { nama: 'Pesawat', icon: '✈️' }, { nama: 'Kereta Api', icon: '🚂' },
        { nama: 'Kapal Laut', icon: '🚢' }, { nama: 'Sepeda', icon: '🚲' }, { nama: 'Bus Sekolah', icon: '🚌' }
    ]},
    { kategori: 'Alam & Cuaca', items: [
        { nama: 'Matahari', icon: '☀️' }, { nama: 'Bulan', icon: '🌙' }, { nama: 'Pelangi', icon: '🌈' },
        { nama: 'Bintang', icon: '⭐' }, { nama: 'Pohon', icon: '🌳' }, { nama: 'Bunga', icon: '🌻' }
    ]},
    { kategori: 'Benda & Alat Sekolah', items: [
        { nama: 'Buku', icon: '📚' }, { nama: 'Pensil', icon: '✏️' }, { nama: 'Tas Sekolah', icon: '🎒' },
        { nama: 'Bola', icon: '⚽' }, { nama: 'Jam Dinding', icon: '⏰' }, { nama: 'Payung', icon: '☂️' }
    ]}
];

let targetGambarObj = { nama: 'Kucing', icon: '🐱' };
let skor1 = 0;

function resetGameGambar() {
    const badge = document.getElementById('kategoriTebakBadge');
    const targetNama = document.getElementById('targetGambarNama');
    const container = document.getElementById('opsiGambarContainer');
    if(!badge || !targetNama || !container) return;

    const grup = bankGambar[Math.floor(Math.random() * bankGambar.length)];
    badge.innerText = 'Kategori: ' + grup.kategori;

    const acakItems = [...grup.items].sort(() => Math.random() - 0.5).slice(0, 5);
    targetGambarObj = acakItems[Math.floor(Math.random() * acakItems.length)];
    targetNama.innerText = targetGambarObj.nama;

    container.innerHTML = '';
    acakItems.forEach(item => {
        const btn = document.createElement('button');
        btn.className = 'p-5 md:p-6 bg-blue-50 hover:bg-blue-100 border-2 border-blue-200 rounded-3xl text-5xl shadow-md transition transform hover:scale-110';
        btn.innerText = item.icon;
        btn.onclick = () => {
            const fb = document.getElementById('gameFeedback');
            if (item.nama === targetGambarObj.nama) {
                skor1 += 10;
                let s1 = document.getElementById('skorGame1');
                if(s1) s1.innerText = skor1;
                if(fb) fb.innerHTML = `<span class="text-green-600">🎉 Benar sekali! Itu gambar ${item.nama}!</span>`;
                setTimeout(resetGameGambar, 1100);
            } else {
                if(fb) fb.innerHTML = `<span class="text-red-500">❌ Bukan, itu ${item.nama}. Ayo cari ${targetGambarObj.nama}!</span>`;
            }
        };
        container.appendChild(btn);
    });
    let fb = document.getElementById('gameFeedback');
    if(fb) fb.innerText = '';
}

let jawabanBenarMat = 0;
let skor2 = 0;
function initBalonGame() {
    const soalMat = document.getElementById('soalMatematika');
    const container = document.getElementById('opsiBalonContainer');
    if(!soalMat || !container) return;

    const a = Math.floor(Math.random() * 8) + 1;
    const b = Math.floor(Math.random() * 8) + 1;
    jawabanBenarMat = a + b;
    soalMat.innerText = `${a} + ${b}`;
    
    let pilihanArr = [jawabanBenarMat, jawabanBenarMat + 2, Math.max(1, jawabanBenarMat - 1), jawabanBenarMat + 3];
    pilihanArr = [...new Set(pilihanArr)];
    while(pilihanArr.length < 4) pilihanArr.push(jawabanBenarMat + pilihanArr.length + 1);
    pilihanArr.sort(() => Math.random() - 0.5);

    container.innerHTML = '';
    pilihanArr.forEach(val => {
        let btn = document.createElement('button');
        btn.className = 'p-5 bg-emerald-100 hover:bg-emerald-200 border-2 border-emerald-300 rounded-full text-xl font-extrabold shadow transition transform hover:scale-110';
        btn.innerText = `🎈 ${val}`;
        btn.onclick = () => {
            let fb2 = document.getElementById('gameFeedback2');
            if (val === jawabanBenarMat) {
                skor2 += 10;
                let s2 = document.getElementById('skorGame2');
                if(s2) s2.innerText = skor2;
                if(fb2) fb2.innerHTML = '<span class="text-green-600">🎈 Benar! Balon hitung tepat!</span>';
                setTimeout(initBalonGame, 1100);
            } else {
                if(fb2) fb2.innerHTML = '<span class="text-red-500">❌ Ups, angka salah! Coba lagi.</span>';
            }
        };
        container.appendChild(btn);
    });
    let fb2 = document.getElementById('gameFeedback2');
    if(fb2) fb2.innerText = '';
}

let modeHuruf = 'abjad';
let skor3 = 0;

const daftarAbjad = [
    { huruf: 'A', baca: 'A (Apel)' }, { huruf: 'B', baca: 'B (Bola)' }, { huruf: 'C', baca: 'C (Ceri)' },
    { huruf: 'D', baca: 'D (Domba)' }, { huruf: 'E', baca: 'E (Elang)' }, { huruf: 'F', baca: 'F (Foto)' },
    { huruf: 'G', baca: 'G (Gajah)' }, { huruf: 'H', baca: 'H (Harimau)' }, { huruf: 'I', baca: 'I (Ikan)' },
    { huruf: 'J', baca: 'J (Jeruk)' }, { huruf: 'K', baca: 'K (Kucing)' }, { huruf: 'L', baca: 'L (Lampu)' },
    { huruf: 'M', baca: 'M (Mangga)' }, { huruf: 'N', baca: 'N (Nanas)' }, { huruf: 'O', baca: 'O (Obat)' },
    { huruf: 'P', baca: 'P (Pisang)' }, { huruf: 'R', baca: 'R (Rusa)' }, { huruf: 'S', baca: 'S (Sapi)' },
    { huruf: 'T', baca: 'T (Topi)' }, { huruf: 'U', baca: 'U (Ular)' }, { huruf: 'W', baca: 'W (Wortel)' }
];

const daftarHijaiyah = [
    { huruf: 'ا', baca: 'Alif (ا)' }, { huruf: 'ب', baca: 'Ba (ب)' }, { huruf: 'ت', baca: 'Ta (ت)' },
    { huruf: 'ث', baca: 'Tsa (ث)' }, { huruf: 'ج', baca: 'Jim (ج)' }, { huruf: 'ح', baca: 'Ha (ح)' },
    { huruf: 'خ', baca: 'Kho (خ)' }, { huruf: 'د', baca: 'Dal (د)' }, { huruf: 'ذ', baca: 'Dzal (ذ)' },
    { huruf: 'ر', baca: 'Ro (ر)' }, { huruf: 'ز', baca: 'Zai (ز)' }, { huruf: 'س', baca: 'Sin (س)' },
    { huruf: 'ش', baca: 'Syin (ش)' }, { huruf: 'ص', baca: 'Shod (ص)' }, { huruf: 'ع', baca: 'Ain (ع)' },
    { huruf: 'ف', baca: 'Fa (ف)' }, { huruf: 'ق', baca: 'Qof (ق)' }, { huruf: 'ك', baca: 'Kaf (ك)' },
    { huruf: 'ل', baca: 'Lam (ل)' }, { huruf: 'م', baca: 'Mim (م)' }, { huruf: 'ن', baca: 'Nun (ن)' },
    { huruf: 'و', baca: 'Wau (و)' }, { huruf: 'هـ', baca: 'Ha (هـ)' }, { huruf: 'ي', baca: 'Ya (ي)' }
];

function setModeHuruf(mode) {
    modeHuruf = mode;
    let btnAbjad = document.getElementById('btnModeAbjad');
    let btnHijaiyah = document.getElementById('btnModeHijaiyah');
    let judul = document.getElementById('judulHurufGame');

    if (mode === 'abjad') {
        if(btnAbjad) btnAbjad.className = 'bg-purple-600 text-white px-3.5 py-1.5 rounded-full text-xs font-bold shadow';
        if(btnHijaiyah) btnHijaiyah.className = 'bg-gray-200 text-gray-700 px-3.5 py-1.5 rounded-full text-xs font-bold';
        if(judul) judul.innerText = 'Temukan Huruf Abjad (A - Z)';
    } else {
        if(btnHijaiyah) btnHijaiyah.className = 'bg-emerald-600 text-white px-3.5 py-1.5 rounded-full text-xs font-bold shadow';
        if(btnAbjad) btnAbjad.className = 'bg-gray-200 text-gray-700 px-3.5 py-1.5 rounded-full text-xs font-bold';
        if(judul) judul.innerText = 'Temukan Huruf Hijaiyah (ا - ي)';
    }
    initHurufGame();
}

function initHurufGame() {
    const targetHurufEl = document.getElementById('targetHuruf');
    const container = document.getElementById('hurufContainer');
    if(!targetHurufEl || !container) return;

    const sumber = (modeHuruf === 'abjad') ? daftarAbjad : daftarHijaiyah;
    const acak = [...sumber].sort(() => Math.random() - 0.5).slice(0, 6);
    const target = acak[Math.floor(Math.random() * acak.length)];

    targetHurufEl.innerText = target.baca;

    container.innerHTML = '';
    acak.forEach(item => {
        let btn = document.createElement('button');
        btn.className = (modeHuruf === 'hijaiyah')
            ? 'p-4 bg-emerald-50 hover:bg-emerald-100 border-2 border-emerald-200 rounded-2xl text-3xl font-arab font-bold shadow transition transform hover:scale-105'
            : 'p-4 bg-purple-50 hover:bg-purple-100 border-2 border-purple-200 rounded-2xl text-2xl font-extrabold shadow transition transform hover:scale-105';
        btn.innerText = item.huruf;
        btn.onclick = () => {
            let fb3 = document.getElementById('gameFeedback3');
            if (item.huruf === target.huruf) {
                skor3 += 10;
                let s3 = document.getElementById('skorGame3');
                if(s3) s3.innerText = skor3;
                if(fb3) fb3.innerHTML = `<span class="text-green-600">🎉 MasyaAllah Hebat! Itu huruf ${item.baca}!</span>`;
                setTimeout(initHurufGame, 1100);
            } else {
                if(fb3) fb3.innerHTML = `<span class="text-red-500">❌ Itu huruf ${item.baca}, ayo cari ${target.baca}!</span>`;
            }
        };
        container.appendChild(btn);
    });
    let fb3 = document.getElementById('gameFeedback3');
    if(fb3) fb3.innerText = '';
}

let carLane = 1;
const lanePositions = ['18%', '50%', '82%'];
let carGameRunning = false;
let carGameInterval = null;
let objLane = 1;
let objY = -40;
let objType = 'star';
let skor4 = 0;

function updateCarPosition() {
    let car = document.getElementById('playerCar');
    if(car) car.style.left = lanePositions[carLane];
}

function moveCar(dir) {
    if (!carGameRunning) return;
    carLane = Math.max(0, Math.min(2, carLane + dir));
    updateCarPosition();
}

document.addEventListener('keydown', (e) => {
    if (!carGameRunning) return;
    if (e.key === 'ArrowLeft') moveCar(-1);
    if (e.key === 'ArrowRight') moveCar(1);
});

function spawnFallingObject() {
    objLane = Math.floor(Math.random() * 3);
    objY = -40;
    objType = (Math.random() < 0.7) ? 'star' : 'rock';
    const el = document.getElementById('fallingObject');
    if(el) {
        el.innerText = (objType === 'star') ? '⭐' : '🪨';
        el.style.left = lanePositions[objLane];
        el.style.top = objY + 'px';
    }
}

function startCarGame() {
    skor4 = 0;
    let s4 = document.getElementById('skorGame4');
    if(s4) s4.innerText = skor4;
    carLane = 1;
    updateCarPosition();
    let overlay = document.getElementById('carOverlay');
    if(overlay) overlay.classList.add('hidden');
    carGameRunning = true;
    spawnFallingObject();

    if (carGameInterval) clearInterval(carGameInterval);
    carGameInterval = setInterval(() => {
        objY += 6;
        const el = document.getElementById('fallingObject');
        if(el) el.style.top = objY + 'px';

        if (objY >= 215 && objY <= 255 && objLane === carLane) {
            if (objType === 'star') {
                skor4 += 10;
                if(s4) s4.innerText = skor4;
                spawnFallingObject();
            } else {
                clearInterval(carGameInterval);
                carGameRunning = false;
                let statusText = document.getElementById('carStatusText');
                if(statusText) statusText.innerText = `Ups Nabrak Batu! Skor Akhir: ${skor4}`;
                if(overlay) overlay.classList.remove('hidden');
            }
        } else if (objY > 290) {
            spawnFallingObject();
        }
    }, 30);
}

window.addEventListener('DOMContentLoaded', () => {
    if(document.getElementById('opsiGambarContainer')) {
        resetGameGambar();
    }
});

function hitungSkorKuis() {
    let totalSoal = 0;
    let skorBenar = 0;
    const items = document.querySelectorAll('.kuis-item');
    
    items.forEach(item => {
        totalSoal++;
        let kunci = item.getAttribute('data-jawaban');
        let radios = item.querySelectorAll('input[type="radio"]');
        let dipilih = '';
        radios.forEach(r => { if(r.checked) dipilih = r.value; });
        
        let feedback = item.querySelector('.hasil-soal');
        if(!feedback) return;

        if(dipilih === kunci) {
            skorBenar++;
            feedback.innerHTML = '<span class="text-emerald-700 bg-emerald-100 px-3 py-1 rounded-xl inline-block"><i class="fa-solid fa-check mr-1"></i> Jawaban Benar! Hebat!</span>';
        } else if(dipilih === '') {
            feedback.innerHTML = '<span class="text-orange-600 bg-orange-100 px-3 py-1 rounded-xl inline-block"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum dijawab (Kunci: ' + kunci + ')</span>';
        } else {
            feedback.innerHTML = '<span class="text-red-600 bg-red-100 px-3 py-1 rounded-xl inline-block"><i class="fa-solid fa-xmark mr-1"></i> Kurang tepat (Kunci yang benar: ' + kunci + ')</span>';
        }
    });

    let nilaiAkhir = (totalSoal > 0) ? (skorBenar / totalSoal) * 100 : 0;
    let teksSkor = document.getElementById('teksSkor');
    let skorHasilBox = document.getElementById('skorHasilBox');
    if(teksSkor) teksSkor.innerText = `Skor Anda: ${nilaiAkhir.toFixed(0)} (${skorBenar} dari ${totalSoal} soal benar)`;
    if(skorHasilBox) skorHasilBox.classList.remove('hidden');
    window.scrollTo({top: document.body.scrollHeight, behavior: 'smooth'});
}

function bunyikanHuruf(teks) {
    let fb = document.getElementById('gameFeedback3');
    if (fb) {
        fb.innerHTML = '<i class="fa-solid fa-volume-high text-purple-600 mr-2"></i> Membunyikan: <b>' + teks + '</b> ✨';
    }
    if ('speechSynthesis' in window) {
        let utterance = new SpeechSynthesisUtterance(teks);
        utterance.lang = 'id-ID';
        window.speechSynthesis.speak(utterance);
    }
}

let posisiMobil = 0;
function gerakkanMobil() {
    posisiMobil += 35;
    if(posisiMobil > 500) posisiMobil = 0;
    let mob = document.getElementById('mobilObjek');
    let sk4 = document.getElementById('skorGame4');
    if(mob) mob.style.marginLeft = posisiMobil + 'px';
    if(sk4) sk4.innerText = posisiMobil;
}
function resetMobil() {
    posisiMobil = 0;
    let mob = document.getElementById('mobilObjek');
    let sk4 = document.getElementById('skorGame4');
    if(mob) mob.style.marginLeft = '0px';
    if(sk4) sk4.innerText = '0';
}