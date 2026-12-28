import { NextResponse } from 'next/server';
import { getConnection } from '../../../lib/db';
import { getClientIP } from '../../../lib/helpers';

export async function POST(req) {
  try {
    const body = await req.json();
    const nama = (body.nama || '').trim();
    const phone = (body.phone || '').trim();
    const ip = getClientIP(req);

    if (!/^[A-Za-z]{3,}_[A-Za-z]{3,}$/.test(nama)) {
      return NextResponse.json({ ok: false, error: 'Format nama salah. Gunakan Nama_Nama' }, { status: 400 });
    }
    if (nama.length > 24) {
      return NextResponse.json({ ok: false, error: 'Nama terlalu panjang (maks 24).' }, { status: 400 });
    }

    const db = await getConnection();

    const [exist] = await db.execute('SELECT id FROM whitelist WHERE nama = ? LIMIT 1', [nama]);
    if (exist.length > 0) {
      await db.end();
      return NextResponse.json({ ok: false, error: 'Nama sudah terdaftar di whitelist.' }, { status: 400 });
    }

    const [existIp] = await db.execute('SELECT id, nama FROM whitelist WHERE ip = ? LIMIT 1', [ip]);
    if (existIp.length > 0) {
      await db.end();
      return NextResponse.json({
        ok: false,
        error: `IP sudah pernah daftar karakter (${existIp[0].nama}).`,
      }, { status: 400 });
    }

    const loginCode = String(Math.floor(100000 + Math.random() * 900000));
    let phoneNum = 0;
    if (/^[0-9]{10,15}$/.test(phone)) phoneNum = Number(phone);

    await db.execute(
      'INSERT INTO whitelist (nama, login_code, phone_number, ip) VALUES (?, ?, ?, ?)',
      [nama, loginCode, phoneNum, ip]
    );
    await db.end();

    return NextResponse.json({
      ok: true,
      data: {
        nama,
        level: 1,
        cash: 0,
        bank: 0,
        frac: 'Penduduk',
        job: 'Pengangguran',
        skin: 0,
        time: new Date().toLocaleString('id-ID'),
        isNew: true,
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
