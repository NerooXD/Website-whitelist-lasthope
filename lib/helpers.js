export function getFractionName(id) {
  const map = {
    0: 'Penduduk', 1: 'LSPD', 2: 'FBI', 3: 'Angkatan Darat', 4: 'Pemerintah',
    5: 'EMS LS', 6: 'SanNews', 7: 'Biker', 8: 'Ballas', 9: 'Vagos',
    10: 'Russian Mafia', 11: 'Grove Street', 12: 'Aztecas', 13: 'Rifa',
    14: 'Angkatan Laut', 15: 'Angkatan Udara', 16: 'Yakuza', 17: 'Columbia',
    18: 'SFPD', 19: 'LVPD', 20: 'EMS SF', 21: 'EMS LV', 22: 'Mekanik', 23: 'Pedagang',
  };
  return map[Number(id)] || 'Penduduk';
}

export function getJobName(id) {
  const map = {
    0: 'Pengangguran', 1: 'Supir Kargo', 2: 'Tukang Ayam', 3: 'Pemeras Susu',
    4: 'Petani', 5: 'Supir Mixer', 7: 'Pekerja Sawit',
  };
  return map[Number(id)] || 'Pengangguran';
}

export function formatMoney(n) {
  return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
}

export function getClientIP(req) {
  const xf = req.headers.get('x-forwarded-for');
  if (xf) return xf.split(',')[0].trim();
  return req.headers.get('x-real-ip') || '0.0.0.0';
}
