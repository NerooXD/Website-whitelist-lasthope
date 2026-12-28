import { NextResponse } from 'next/server';
import { getConnection } from '../../../lib/db';
import { getFractionName, getJobName } from '../../../lib/helpers';

export async function POST(req) {
  try {
    const body = await req.json();
    const nama = (body.nama || '').trim();
    const password = body.password || '';

    if (!nama || !password) {
      return NextResponse.json({ ok: false, error: 'Nama dan password wajib diisi.' }, { status: 400 });
    }

    const db = await getConnection();
    const [rows] = await db.execute(
      'SELECT pName, pPassword, pMail, pLevel, pCash, pBank, pMember, pJob, pSkin FROM accounts WHERE pName = ? LIMIT 1',
      [nama]
    );
    await db.end();

    if (!rows.length) {
      return NextResponse.json({ ok: false, error: 'Akun tidak ditemukan. Pastikan sudah register di game.' }, { status: 404 });
    }

    const row = rows[0];
    if (String(password).toLowerCase() !== String(row.pPassword).toLowerCase()) {
      return NextResponse.json({ ok: false, error: 'Nama atau password salah.' }, { status: 401 });
    }

    let skin = Number(row.pSkin || 0);
    if (skin < 0 || skin > 311) skin = 0;
    let bank = row.pBank;
    if (bank === null || bank === undefined || isNaN(Number(bank))) bank = 0;

    return NextResponse.json({
      ok: true,
      data: {
        nama: row.pName,
        mail: row.pMail || '-',
        level: Number(row.pLevel || 1),
        cash: Number(row.pCash || 0),
        bank: Number(bank),
        frac: getFractionName(row.pMember),
        job: getJobName(row.pJob),
        skin,
        time: new Date().toLocaleString('id-ID'),
        isNew: false,
      },
    });
  } catch (e) {
    console.error(e);
    return NextResponse.json({
      ok: false,
      error: 'Database error: ' + (e.message || 'gagal koneksi'),
    }, { status: 500 });
  }
}
