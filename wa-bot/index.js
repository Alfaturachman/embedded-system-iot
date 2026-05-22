const { Client, LocalAuth } = require('whatsapp-web.js');
const qrcode = require('qrcode-terminal');
const mysql = require('mysql2/promise');

const db = mysql.createPool({
    host: 'localhost',
    user: 'root',
    password: '',
    database: 'api-st',
    waitForConnections: true,
    charset: 'utf8mb4',
});

const client = new Client({
    authStrategy: new LocalAuth(),
    puppeteer: { headless: true, args: ['--no-sandbox'] },
});

client.on('qr', (qr) => {
    qrcode.generate(qr, { small: true });
    console.log('\nScan QR code di atas dengan WhatsApp Anda\n');
});

client.on('ready', () => {
    console.log('WhatsApp bot siap!');
});

client.on('auth_failure', (msg) => {
    console.error('Auth failure:', msg);
});

client.on('disconnected', (reason) => {
    console.log('WhatsApp terputus:', reason);
});

client.on('message', async (msg) => {
    try {
        const from = msg.from;
        const body = (msg.body || '').trim();
        let name = from;

        try {
            const contact = await msg.getContact();
            name = contact.pushname || contact.name || from;
        } catch (_) {}

        if (!body) return;

        const msgId = await simpanPesan(from, name, body);

        if (body.startsWith('!')) {
            const reply = await handlePerintah(msg, from, body);
            if (reply) simpanBalasan(msgId, reply);
            return;
        }

        const reply = await handleAutoReply(msg, from, body);
        if (reply) simpanBalasan(msgId, reply);
    } catch (err) {
        console.error('Error:', err.message);
    }
});

async function simpanPesan(from, name, pesan) {
    try {
        const [result] = await db.execute(
            'INSERT INTO wa_messages (`from`, `name`, `message`) VALUES (?, ?, ?)',
            [from, name, pesan],
        );
        return result.insertId;
    } catch (_) {
        return null;
    }
}

async function simpanBalasan(msgId, reply) {
    if (!msgId) return;
    try {
        await db.execute('UPDATE wa_messages SET reply = ? WHERE id = ?', [
            reply,
            msgId,
        ]);
    } catch (_) {}
}

async function simpanRiwayat(keterangan) {
    try {
        await db.execute('INSERT INTO history (keterangan) VALUES (?)', [
            keterangan,
        ]);
    } catch (_) {}
}

async function handlePerintah(msg, from, body) {
    const parts = body.split(/\s+/);
    const cmd = parts[0].toLowerCase();
    const arg = parts.slice(1).join(' ');

    if (cmd === '!help') {
        const reply =
            `┌── *Daftar Perintah* ──\n` +
            `│ !list / !status — Lihat semua data\n` +
            `│ !on <id> — Nyalakan device\n` +
            `│ !off <id> — Matikan device\n` +
            `│ !detail <id> — Detail device\n` +
            `│ !parkir — Cek parkir (kosong/terisi + biaya)\n` +
            `│ !rekap — Riwayat parkir hari ini\n` +
            `│ !help — Bantuan ini\n` +
            `└────────────────────`;
        await msg.reply(reply);
        return reply;
    }

    if (cmd === '!list' || cmd === '!status') {
        let [rows] = [];
        try {
            [rows] = await db.query(
                'SELECT id, keterangan, status FROM data_rumah ORDER BY id ASC',
            );
        } catch (_) {
            const reply = 'Gagal mengambil data dari database.';
            await msg.reply(reply);
            return reply;
        }

        if (rows.length === 0) {
            await msg.reply('Belum ada data tersimpan.');
            return 'Belum ada data tersimpan.';
        }

        let reply = '┌── *Data Rumah* ──\n';
        for (const r of rows) {
            const icon = r.status?.toLowerCase() === 'on' ? '🟢' : '🔴';
            reply += `│ ${icon} #${r.id} ${r.keterangan} = ${r.status}\n`;
        }
        reply += '└───────────────────';
        await msg.reply(reply);
        return reply;
    }

    if ((cmd === '!on' || cmd === '!off') && arg) {
        const id = parseInt(arg, 10);
        if (isNaN(id)) {
            await msg.reply('ID tidak valid. Gunakan: !on 1');
            return 'ID tidak valid';
        }

        const statusBaru = cmd === '!on' ? 'on' : 'off';

        try {
            await db.execute('UPDATE data_rumah SET status = ? WHERE id = ?', [
                statusBaru,
                id,
            ]);

            const [rows] = await db.execute(
                'SELECT keterangan FROM data_rumah WHERE id = ?',
                [id],
            );

            if (rows.length === 0) {
                await msg.reply(`Data #${id} tidak ditemukan.`);
                return `Data #${id} tidak ditemukan.`;
            }

            const keterangan = rows[0].keterangan;
            await simpanRiwayat(
                `[WA] ${cmd === '!on' ? 'Menyalakan' : 'Mematikan'} ${keterangan} (id=${id})`,
            );

            const icon = cmd === '!on' ? '🟢' : '🔴';
            const reply = `${icon} *${keterangan}* #${id} → *${statusBaru}*`;
            await msg.reply(reply);
            return reply;
        } catch (e) {
            const reply = 'Gagal mengubah status.';
            await msg.reply(reply);
            return reply;
        }
    }

    if (cmd === '!detail' && arg) {
        const id = parseInt(arg, 10);
        if (isNaN(id)) {
            await msg.reply('ID tidak valid. Gunakan: !detail 1');
            return 'ID tidak valid';
        }

        let [rows] = [];
        try {
            [rows] = await db.execute(
                'SELECT id, keterangan, status FROM data_rumah WHERE id = ?',
                [id],
            );
        } catch (_) {
            const reply = 'Gagal mengambil data.';
            await msg.reply(reply);
            return reply;
        }

        if (rows.length === 0) {
            await msg.reply(`Data #${id} tidak ditemukan.`);
            return `Data #${id} tidak ditemukan.`;
        }

        const r = rows[0];
        const icon = r.status?.toLowerCase() === 'on' ? '🟢' : '🔴';
        const reply =
            `┌── *Detail #${r.id}* ──\n` +
            `│ ${icon} Keterangan: ${r.keterangan}\n` +
            `│ Status: ${r.status}\n` +
            `└────────────────────`;
        await msg.reply(reply);
        return reply;
    }

    if (cmd === '!parkir') {
        let [rows] = [];
        try {
            [rows] = await db.query(
                'SELECT slot_number, status, distance_cm, updated_at FROM parking_slots WHERE status IS NOT NULL',
            );
        } catch (_) {
            const reply =
                'Data parkir belum tersedia. Jalankan migration parking.sql dulu.';
            await msg.reply(reply);
            return reply;
        }

        if (rows.length === 0) {
            await msg.reply('Belum ada slot parkir terdaftar.');
            return 'Belum ada slot parkir terdaftar.';
        }

        let reply = '┌── *Smart Parking* ──\n';
        for (const r of rows) {
            const icon = r.status === 'occupied' ? '🔴' : '🟢';
            const label = r.status === 'occupied' ? 'Terisi' : 'Kosong';
            reply += `│ ${icon} Slot ${r.slot_number}: *${label}*`;
            if (r.distance_cm !== null) reply += ` (${r.distance_cm}cm)`;
            reply += '\n';
        }

        let [bill] = [];
        try {
            [bill] = await db.query(
                "SELECT TIMESTAMPDIFF(MINUTE, enter_at, NOW()) AS durasi, total_cost FROM parking_bills WHERE status = 'active' AND slot_id = (SELECT id FROM parking_slots WHERE slot_number = 1) LIMIT 1",
            );
        } catch (_) {}

        if (bill && bill.length > 0) {
            const jam = Math.floor(bill[0].durasi / 60);
            const menit = bill[0].durasi % 60;
            reply += `│ Durasi: ${jam}j ${menit}m\n`;
            reply += `│ Biaya: Rp ${Number(bill[0].total_cost).toLocaleString('id-ID')}\n`;
        }

        reply += '└─────────────────────';
        await msg.reply(reply);
        return reply;
    }

    if (cmd === '!rekap') {
        let [bills] = [];
        try {
            [bills] = await db.query(
                'SELECT enter_at, exit_at, duration_minutes, total_cost, status FROM parking_bills WHERE DATE(enter_at) = CURDATE() ORDER BY id DESC LIMIT 10',
            );
        } catch (_) {
            const reply = 'Data rekap belum tersedia.';
            await msg.reply(reply);
            return reply;
        }

        if (bills.length === 0) {
            await msg.reply('Belum ada riwayat parkir hari ini.');
            return 'Belum ada riwayat parkir hari ini.';
        }

        let totalPendapatan = 0;
        let reply = '┌── *Rekap Parkir Hari Ini* ──\n';
        for (const b of bills) {
            const statusIcon = b.status === 'active' ? '⏳' : '✅';
            const durasi = b.duration_minutes ? `${b.duration_minutes}m` : '-';
            const biaya =
                b.status === 'done'
                    ? `Rp ${Number(b.total_cost).toLocaleString('id-ID')}`
                    : '⏳';
            const jamMasuk = b.enter_at ? b.enter_at.substring(11, 16) : '-';
            reply += `│ ${statusIcon} ${jamMasuk} | ${durasi} | ${biaya}\n`;
            if (b.status === 'done') totalPendapatan += Number(b.total_cost);
        }
        reply += `│\n│ 💰 *Total: Rp ${totalPendapatan.toLocaleString('id-ID')}*\n`;
        reply += '└──────────────────────────────';
        await msg.reply(reply);
        return reply;
    }

    const [replies] = await db.query(
        'SELECT reply_text FROM wa_replies WHERE keyword = ? AND is_active = 1 LIMIT 1',
        [body],
    );

    if (replies.length > 0) {
        await msg.reply(replies[0].reply_text);
        return replies[0].reply_text;
    }

    return null;
}

async function handleAutoReply(msg, from, body) {
    let [replies] = [];
    try {
        [replies] = await db.query(
            'SELECT keyword, reply_text FROM wa_replies WHERE is_active = 1',
        );
    } catch (_) {
        return null;
    }

    for (const r of replies) {
        if (body.toLowerCase().includes(r.keyword.toLowerCase())) {
            await msg.reply(r.reply_text);
            return r.reply_text;
        }
    }
    return null;
}

client.initialize();
