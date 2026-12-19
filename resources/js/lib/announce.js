/**
 * Panggilan suara antrean memakai Web Speech API bawaan browser.
 * Dipakai bersama oleh layar antrean publik dan ruang dokter agar kalimatnya sama.
 */
export function isSpeechSupported() {
    return typeof window !== 'undefined' && 'speechSynthesis' in window;
}

/**
 * Memuat daftar suara lebih awal; sebagian browser baru mengisinya setelah dipanggil sekali.
 */
export function primeSpeechVoices() {
    if (isSpeechSupported()) {
        window.speechSynthesis.getVoices();
    }
}

export function stopAnnouncement() {
    if (isSpeechSupported()) {
        window.speechSynthesis.cancel();
    }
}

/**
 * @param {{ queueNumber: string, patientName?: string|null, polyclinicName: string }} queue
 */
export function announceQueue({ queueNumber, patientName, polyclinicName }) {
    if (!isSpeechSupported() || !queueNumber) {
        return;
    }

    const sentence = [`Nomor antrean ${queueNumber}.`, patientName ? `${patientName}.` : null, `Silakan menuju ${polyclinicName}.`]
        .filter(Boolean)
        .join(' ');

    const utterance = new SpeechSynthesisUtterance(sentence);
    utterance.lang = 'id-ID';
    utterance.rate = 0.92;

    const indonesianVoice = window.speechSynthesis
        .getVoices()
        .find((voice) => voice.lang?.toLowerCase().startsWith('id'));

    if (indonesianVoice) {
        utterance.voice = indonesianVoice;
    }

    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(utterance);
}
