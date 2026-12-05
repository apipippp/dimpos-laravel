// DimPOS Native Windows Launcher (C++20 / Win32 API)
// Menjalankan server lokal Laravel (--host=0.0.0.0 --port=8000) agar bisa diakses
// dari laptop kasir maupun HP dalam 1 Wi-Fi, menampilkan panduan ramah pengguna
// di terminal, dan otomatis membuka aplikasi kasir di browser.

#ifndef UNICODE
#define UNICODE
#endif
#ifndef _UNICODE
#define _UNICODE
#endif
#ifndef WIN32_LEAN_AND_MEAN
#define WIN32_LEAN_AND_MEAN
#endif

#include <winsock2.h>
#include <ws2tcpip.h>
#include <iphlpapi.h>
#include <windows.h>
#include <shellapi.h>

#include <algorithm>
#include <atomic>
#include <chrono>
#include <cstdint>
#include <filesystem>
#include <iostream>
#include <optional>
#include <string>
#include <thread>
#include <vector>

namespace fs = std::filesystem;

namespace {

constexpr uint16_t kPort = 8000;
std::atomic<bool> g_stopRequested{false};
HANDLE g_jobForCtrl = nullptr;

// ---------- RAII Wrappers ----------
struct UniqueHandle {
    HANDLE h = nullptr;
    UniqueHandle() = default;
    explicit UniqueHandle(HANDLE handle) : h(handle) {}
    ~UniqueHandle() { reset(); }
    UniqueHandle(const UniqueHandle&) = delete;
    UniqueHandle& operator=(const UniqueHandle&) = delete;
    UniqueHandle(UniqueHandle&& o) noexcept : h(o.h) { o.h = nullptr; }
    UniqueHandle& operator=(UniqueHandle&& o) noexcept {
        if (this != &o) { reset(); h = o.h; o.h = nullptr; }
        return *this;
    }
    void reset(HANDLE nh = nullptr) {
        if (h && h != INVALID_HANDLE_VALUE) CloseHandle(h);
        h = nh;
    }
    explicit operator bool() const { return h != nullptr && h != INVALID_HANDLE_VALUE; }
};

struct WsaGuard {
    bool ok = false;
    WsaGuard() {
        WSADATA wsa{};
        ok = (WSAStartup(MAKEWORD(2, 2), &wsa) == 0);
    }
    ~WsaGuard() {
        if (ok) WSACleanup();
    }
};

// ---------- Console Styling ----------
struct Ansi {
    bool enabled = false;
    const char* reset()  const { return enabled ? "\x1b[0m"    : ""; }
    const char* bold()   const { return enabled ? "\x1b[1m"    : ""; }
    const char* dim()    const { return enabled ? "\x1b[90m"   : ""; }
    const char* green()  const { return enabled ? "\x1b[92m"   : ""; }
    const char* yellow() const { return enabled ? "\x1b[93m"   : ""; }
    const char* cyan()   const { return enabled ? "\x1b[96m"   : ""; }
    const char* red()    const { return enabled ? "\x1b[91m"   : ""; }
    const char* white()  const { return enabled ? "\x1b[97m"   : ""; }
};

Ansi initConsole() {
    SetConsoleOutputCP(CP_UTF8);
    SetConsoleCP(CP_UTF8);
    SetConsoleTitleW(L"DimPOS \u2014 Server Kasir Cemil.Land");

    Ansi a;
    HANDLE out = GetStdHandle(STD_OUTPUT_HANDLE);
    if (out && out != INVALID_HANDLE_VALUE) {
        DWORD mode = 0;
        if (GetConsoleMode(out, &mode)) {
            if (SetConsoleMode(out, mode | ENABLE_VIRTUAL_TERMINAL_PROCESSING)) {
                a.enabled = true;
            }
        }
    }
    return a;
}

std::string wideToUtf8(const std::wstring& w) {
    if (w.empty()) return {};
    int len = WideCharToMultiByte(CP_UTF8, 0, w.data(), static_cast<int>(w.size()), nullptr, 0, nullptr, nullptr);
    if (len <= 0) return {};
    std::string out(static_cast<size_t>(len), '\0');
    WideCharToMultiByte(CP_UTF8, 0, w.data(), static_cast<int>(w.size()), out.data(), len, nullptr, nullptr);
    return out;
}

void pauseBeforeExit(bool interactive) {
    if (!interactive) return;
    std::cout << "\nTekan [Enter] untuk menutup jendela ini...";
    std::string dummy;
    std::getline(std::cin, dummy);
}

// ---------- Path & PHP Discovery ----------
fs::path getExecutableDir() {
    std::wstring buf(MAX_PATH, L'\0');
    DWORD len = GetModuleFileNameW(nullptr, buf.data(), static_cast<DWORD>(buf.size()));
    while (len >= buf.size() - 1 && buf.size() < 32768) {
        buf.resize(buf.size() * 2, L'\0');
        len = GetModuleFileNameW(nullptr, buf.data(), static_cast<DWORD>(buf.size()));
    }
    buf.resize(len);
    return fs::path(buf).parent_path();
}

std::optional<fs::path> findProjectRoot(const fs::path& exeDir) {
    std::error_code ec;
    if (fs::exists(exeDir / "artisan", ec)) return exeDir;
    if (fs::exists(exeDir / "dimpos-laravel" / "artisan", ec)) return exeDir / "dimpos-laravel";
    fs::path parent = exeDir.parent_path();
    if (!parent.empty()) {
        if (fs::exists(parent / "artisan", ec)) return parent;
        if (fs::exists(parent / "dimpos-laravel" / "artisan", ec)) return parent / "dimpos-laravel";
    }
    return std::nullopt;
}

std::optional<fs::path> findNewestPhpInDir(const fs::path& baseDir) {
    std::error_code ec;
    if (!fs::exists(baseDir, ec) || !fs::is_directory(baseDir, ec)) return std::nullopt;
    std::vector<fs::path> found;
    for (const auto& entry : fs::directory_iterator(baseDir, ec)) {
        if (!entry.is_directory(ec)) continue;
        fs::path candidate = entry.path() / "php.exe";
        if (fs::exists(candidate, ec)) found.push_back(candidate);
    }
    if (found.empty()) return std::nullopt;
    std::sort(found.begin(), found.end());
    return found.back();
}

std::optional<fs::path> findPhpExecutable(const fs::path& projectRoot, const fs::path& exeDir) {
    std::error_code ec;

    // 1. Prioritaskan PHP portable yang dibundel bersama installer (.\php\php.exe)
    for (const fs::path& bundled : {projectRoot / L"php" / L"php.exe", exeDir / L"php" / L"php.exe"}) {
        if (fs::exists(bundled, ec)) return bundled;
    }

    // 2. Cek PATH sistem
    std::wstring buf(MAX_PATH, L'\0');
    DWORD len = SearchPathW(nullptr, L"php.exe", nullptr, static_cast<DWORD>(buf.size()), buf.data(), nullptr);
    if (len > 0 && len < buf.size()) {
        buf.resize(len);
        return fs::path(buf);
    }

    // 3. Cek instalasi Laragon umum (C:\laragon, D:\laragon)
    for (const wchar_t* laragonPhp : {L"C:\\laragon\\bin\\php", L"D:\\laragon\\bin\\php"}) {
        if (auto p = findNewestPhpInDir(laragonPhp)) return p;
    }

    // 4. Cek instalasi XAMPP / PHP standalone umum
    for (const wchar_t* direct : {L"C:\\xampp\\php\\php.exe", L"D:\\xampp\\php\\php.exe", L"C:\\php\\php.exe"}) {
        fs::path p(direct);
        if (fs::exists(p, ec)) return p;
    }
    return std::nullopt;
}

// ---------- Networking (Port Check & LAN IPv4 Detection) ----------
bool isPortListening(uint16_t port, int timeoutMs = 200) {
    SOCKET sock = socket(AF_INET, SOCK_STREAM, IPPROTO_TCP);
    if (sock == INVALID_SOCKET) return false;

    u_long nonBlocking = 1;
    ioctlsocket(sock, FIONBIO, &nonBlocking);

    sockaddr_in addr{};
    addr.sin_family = AF_INET;
    addr.sin_port = htons(port);
    inet_pton(AF_INET, "127.0.0.1", &addr.sin_addr);

    int res = connect(sock, reinterpret_cast<sockaddr*>(&addr), sizeof(addr));
    bool open = false;
    if (res == 0) {
        open = true;
    } else if (WSAGetLastError() == WSAEWOULDBLOCK) {
        fd_set writeSet{};
        FD_ZERO(&writeSet);
        FD_SET(sock, &writeSet);
        timeval tv{};
        tv.tv_sec = timeoutMs / 1000;
        tv.tv_usec = (timeoutMs % 1000) * 1000;
        if (select(0, nullptr, &writeSet, nullptr, &tv) > 0) {
            int soErr = 0;
            int optLen = sizeof(soErr);
            if (getsockopt(sock, SOL_SOCKET, SO_ERROR, reinterpret_cast<char*>(&soErr), &optLen) == 0 && soErr == 0) {
                open = true;
            }
        }
    }
    closesocket(sock);
    return open;
}

bool containsCaseInsensitive(const std::wstring& hay, const wchar_t* needle) {
    std::wstring h = hay;
    std::wstring n(needle);
    std::transform(h.begin(), h.end(), h.begin(), ::towlower);
    std::transform(n.begin(), n.end(), n.begin(), ::towlower);
    return h.find(n) != std::wstring::npos;
}

bool isVirtualAdapter(const std::wstring& desc, const std::wstring& friendly) {
    static const wchar_t* kVirtualKeywords[] = {
        L"virtual", L"vmware", L"virtualbox", L"hyper-v", L"vethernet",
        L"wsl", L"loopback", L"tailscale", L"zerotier", L"radmin",
        L"hamachi", L"wireguard", L"openvpn", L"nordlynx", L"docker"
    };
    for (const wchar_t* kw : kVirtualKeywords) {
        if (containsCaseInsensitive(desc, kw) || containsCaseInsensitive(friendly, kw)) {
            return true;
        }
    }
    return false;
}

bool isPrivateLanIpv4(const in_addr& addr) {
    const uint32_t ip = ntohl(addr.s_addr);
    const uint8_t b1 = static_cast<uint8_t>((ip >> 24) & 0xFF);
    const uint8_t b2 = static_cast<uint8_t>((ip >> 16) & 0xFF);
    if (b1 == 192 && b2 == 168) return true;
    if (b1 == 10) return true;
    if (b1 == 172 && b2 >= 16 && b2 <= 31) return true;
    return false;
}

struct LanCandidate {
    std::string ip;
    std::string label;
    int score = 0;
};

std::vector<LanCandidate> detectLanIpv4Addresses() {
    ULONG bufSize = 16 * 1024;
    std::vector<uint8_t> buffer(bufSize);
    ULONG ret = GetAdaptersAddresses(AF_INET, GAA_FLAG_SKIP_ANYCAST | GAA_FLAG_SKIP_MULTICAST | GAA_FLAG_SKIP_DNS_SERVER,
                                     nullptr, reinterpret_cast<PIP_ADAPTER_ADDRESSES>(buffer.data()), &bufSize);
    if (ret == ERROR_BUFFER_OVERFLOW) {
        buffer.resize(bufSize);
        ret = GetAdaptersAddresses(AF_INET, GAA_FLAG_SKIP_ANYCAST | GAA_FLAG_SKIP_MULTICAST | GAA_FLAG_SKIP_DNS_SERVER,
                                   nullptr, reinterpret_cast<PIP_ADAPTER_ADDRESSES>(buffer.data()), &bufSize);
    }
    std::vector<LanCandidate> results;
    if (ret != NO_ERROR) return results;

    for (auto* a = reinterpret_cast<PIP_ADAPTER_ADDRESSES>(buffer.data()); a != nullptr; a = a->Next) {
        if (a->OperStatus != IfOperStatusUp) continue;
        if (a->IfType == IF_TYPE_SOFTWARE_LOOPBACK) continue;

        std::wstring desc = a->Description ? a->Description : L"";
        std::wstring friendly = a->FriendlyName ? a->FriendlyName : L"";
        bool virt = isVirtualAdapter(desc, friendly);

        for (auto* u = a->FirstUnicastAddress; u != nullptr; u = u->Next) {
            if (!u->Address.lpSockaddr || u->Address.lpSockaddr->sa_family != AF_INET) continue;
            auto* sin = reinterpret_cast<sockaddr_in*>(u->Address.lpSockaddr);
            if (!isPrivateLanIpv4(sin->sin_addr)) continue;

            char ipStr[INET_ADDRSTRLEN]{};
            if (!inet_ntop(AF_INET, &sin->sin_addr, ipStr, sizeof(ipStr))) continue;

            int score = 0;
            if (!virt) score += 100;
            if (a->IfType == IF_TYPE_IEEE80211) score += 30;      // Wi-Fi
            else if (a->IfType == IF_TYPE_ETHERNET_CSMACD) score += 20; // LAN Kabel
            if (std::string(ipStr).rfind("192.168.", 0) == 0) score += 10;

            results.push_back(LanCandidate{ipStr, wideToUtf8(friendly), score});
        }
    }

    std::sort(results.begin(), results.end(), [](const LanCandidate& x, const LanCandidate& y) {
        return x.score > y.score;
    });
    return results;
}

// ---------- Browser Auto-Launch ----------
std::optional<fs::path> findAppBrowser() {
    std::error_code ec;
    wchar_t localApp[MAX_PATH]{};
    DWORD n = GetEnvironmentVariableW(L"LOCALAPPDATA", localApp, MAX_PATH);
    std::vector<fs::path> candidates = {
        L"C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe",
        L"C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe",
        L"C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe",
        L"C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe",
    };
    if (n > 0 && n < MAX_PATH) {
        candidates.insert(candidates.begin(), fs::path(localApp) / L"Google\\Chrome\\Application\\chrome.exe");
    }
    for (const auto& c : candidates) {
        if (fs::exists(c, ec)) return c;
    }
    return std::nullopt;
}

void openDimPosInBrowser(const std::wstring& url) {
    if (auto browser = findAppBrowser()) {
        std::wstring args = L"--app=" + url;
        HINSTANCE r = ShellExecuteW(nullptr, L"open", browser->c_str(), args.c_str(), nullptr, SW_SHOWNORMAL);
        if (reinterpret_cast<INT_PTR>(r) > 32) return;
    }
    ShellExecuteW(nullptr, L"open", url.c_str(), nullptr, nullptr, SW_SHOWNORMAL);
}

// ---------- Single-Instance: Fokus Jendela DimPOS yang Sudah Terbuka ----------
struct FindDimPosCtx {
    HWND ownConsole = nullptr;
    HWND foundBrowser = nullptr;
};

BOOL CALLBACK enumWindowsProc(HWND hwnd, LPARAM lParam) {
    auto* ctx = reinterpret_cast<FindDimPosCtx*>(lParam);
    if (!IsWindowVisible(hwnd) || hwnd == ctx->ownConsole) return TRUE;

    wchar_t title[256]{};
    int len = GetWindowTextW(hwnd, title, 256);
    if (len <= 0) return TRUE;

    std::wstring t(title, static_cast<size_t>(len));
    // Abaikan jendela terminal server launcher sendiri
    if (t.find(L"Server Kasir Cemil.Land") != std::wstring::npos) return TRUE;

    // Cocokkan jendela browser/app DimPOS (semua halaman DimPOS bertitel "... · DimPOS")
    wchar_t cls[128]{};
    GetClassNameW(hwnd, cls, 128);
    std::wstring className(cls);
    bool isBrowserWin = (className.find(L"Chrome_WidgetWin") != std::wstring::npos ||
                         className.find(L"MozillaWindowClass") != std::wstring::npos);

    if (t.find(L"\u00B7 DimPOS") != std::wstring::npos || (isBrowserWin && t.find(L"DimPOS") != std::wstring::npos)) {
        ctx->foundBrowser = hwnd;
        return FALSE;
    }
    return TRUE;
}

bool focusExistingDimPosWindow() {
    FindDimPosCtx ctx{};
    ctx.ownConsole = GetConsoleWindow();
    EnumWindows(enumWindowsProc, reinterpret_cast<LPARAM>(&ctx));
    if (!ctx.foundBrowser) return false;

    if (IsIconic(ctx.foundBrowser)) {
        ShowWindow(ctx.foundBrowser, SW_RESTORE);
    } else {
        ShowWindow(ctx.foundBrowser, SW_SHOW);
    }

    HWND fg = GetForegroundWindow();
    DWORD fgTid = fg ? GetWindowThreadProcessId(fg, nullptr) : 0;
    DWORD curTid = GetCurrentThreadId();
    bool attached = false;
    if (fgTid && fgTid != curTid) {
        attached = (AttachThreadInput(curTid, fgTid, TRUE) != 0);
    }
    BringWindowToTop(ctx.foundBrowser);
    SetForegroundWindow(ctx.foundBrowser);
    if (attached) {
        AttachThreadInput(curTid, fgTid, FALSE);
    }
    return true;
}

// ---------- Ctrl+C / Close Handler ----------
BOOL WINAPI consoleCtrlHandler(DWORD ctrlType) {
    if (ctrlType == CTRL_C_EVENT || ctrlType == CTRL_BREAK_EVENT ||
        ctrlType == CTRL_CLOSE_EVENT || ctrlType == CTRL_SHUTDOWN_EVENT) {
        g_stopRequested.store(true);
        if (g_jobForCtrl) {
            TerminateJobObject(g_jobForCtrl, 0);
        }
        return TRUE;
    }
    return FALSE;
}

// ---------- Friendly Terminal Dashboard ----------
void printHeader(const Ansi& c) {
    std::cout << "\n";
    std::cout << c.cyan() << c.bold()
              << "  =============================================================\n"
              << "       DimPOS  |  Kasir Cemil.Land  (Order Fast, Close Smart)  \n"
              << "  =============================================================\n"
              << c.reset();
}

void printReadyDashboard(const Ansi& c, const std::vector<LanCandidate>& lans, bool alreadyRunning) {
    std::cout << "\n";
    if (alreadyRunning) {
        std::cout << "  " << c.yellow() << c.bold() << "[INFO] Server DimPOS sudah aktif berjalan sebelumnya." << c.reset() << "\n";
    } else {
        std::cout << "  " << c.green() << c.bold() << "[AKTIF] Server Kasir DimPOS siap digunakan!" << c.reset() << "\n";
    }
    std::cout << "  -------------------------------------------------------------\n\n";

    std::cout << "  " << c.bold() << c.white() << "1. BUKA DI LAPTOP KASIR INI:" << c.reset() << "\n";
    std::cout << "     " << c.cyan() << c.bold() << "http://127.0.0.1:" << kPort << c.reset() << "\n";
    std::cout << "     " << c.dim() << "(Otomatis terbuka di jendela aplikasi browser)" << c.reset() << "\n\n";

    std::cout << "  " << c.bold() << c.white() << "2. BUKA DARI HP STAF / PEMILIK (1 WI-FI YANG SAMA):" << c.reset() << "\n";
    if (!lans.empty()) {
        std::cout << "     " << c.green() << c.bold() << "http://" << lans[0].ip << ":" << kPort << c.reset()
                  << c.dim() << "  (" << lans[0].label << ")" << c.reset() << "\n";
        for (size_t i = 1; i < lans.size() && i < 3; ++i) {
            if (lans[i].score >= 100) {
                std::cout << "     " << c.dim() << "Alternatif: http://" << lans[i].ip << ":" << kPort
                          << " (" << lans[i].label << ")" << c.reset() << "\n";
            }
        }
        std::cout << "\n     " << c.dim() << "Tips HP: buka link di atas via Chrome/Safari, lalu pilih" << c.reset() << "\n";
        std::cout << "     " << c.dim() << "\"Tambahkan ke Layar Utama\" agar jadi ikon aplikasi DimPOS." << c.reset() << "\n\n";
    } else {
        std::cout << "     " << c.yellow() << "Wi-Fi lokal belum terdeteksi." << c.reset() << "\n";
        std::cout << "     " << c.dim() << "Hubungkan laptop & HP ke Wi-Fi toko yang sama, lalu buka ulang." << c.reset() << "\n\n";
    }

    std::cout << "  " << c.bold() << c.white() << "3. AKUN LOGIN BAWAAN:" << c.reset() << "\n";
    std::cout << "     Admin : " << c.bold() << "admin" << c.reset() << " / " << c.bold() << "admin123" << c.reset()
              << "    |    Kasir : " << c.bold() << "kasir" << c.reset() << " / " << c.bold() << "kasir123" << c.reset() << "\n\n";

    std::cout << "  -------------------------------------------------------------\n";
    if (!alreadyRunning) {
        std::cout << "  " << c.yellow() << c.bold() << "PENTING:" << c.reset()
                  << " Biarkan jendela ini tetap terbuka selama kasir beroperasi.\n";
        std::cout << "  Tutup jendela ini (tombol X) atau tekan " << c.bold() << "Ctrl+C" << c.reset()
                  << " saat toko tutup.\n";
        std::cout << "  -------------------------------------------------------------\n";
    }
    std::cout << std::flush;
}

} // namespace

int main(int argc, char* argv[]) {
    bool openBrowser = true;
    bool selfTestMode = false;
    for (int i = 1; i < argc; ++i) {
        std::string arg = argv[i];
        if (arg == "--no-browser") openBrowser = false;
        if (arg == "--self-test") { openBrowser = false; selfTestMode = true; }
    }

    Ansi c = initConsole();
    WsaGuard wsa;
    std::wstring localUrl = L"http://127.0.0.1:" + std::to_wstring(kPort);

    // Single-instance guard: cegah terminal & jendela aplikasi duplikat saat ikon diklik lagi
    UniqueHandle singleMutex(CreateMutexW(nullptr, FALSE, L"Local\\DimPOS_CemilLand_Launcher_Mutex"));
    bool mutexExists = (singleMutex && GetLastError() == ERROR_ALREADY_EXISTS);
    if (!selfTestMode && (mutexExists || isPortListening(kPort))) {
        if (HWND con = GetConsoleWindow()) {
            ShowWindow(con, SW_HIDE);
        }
        if (openBrowser && !focusExistingDimPosWindow()) {
            openDimPosInBrowser(localUrl);
        }
        return 0;
    }

    printHeader(c);

    fs::path exeDir = getExecutableDir();
    auto rootOpt = findProjectRoot(exeDir);
    if (!rootOpt) {
        std::cout << "\n  " << c.red() << c.bold() << "[GAGAL] Folder proyek DimPOS (file 'artisan') tidak ditemukan." << c.reset() << "\n";
        std::cout << "  Pastikan DimPOS.exe berada di dalam folder 'dimpos-laravel'.\n";
        pauseBeforeExit(!selfTestMode);
        return 1;
    }
    fs::path projectRoot = *rootOpt;

    auto lans = detectLanIpv4Addresses();

    if (isPortListening(kPort)) {
        printReadyDashboard(c, lans, true);
        if (openBrowser && !focusExistingDimPosWindow()) openDimPosInBrowser(localUrl);
        return 0;
    }

    auto phpOpt = findPhpExecutable(projectRoot, exeDir);
    if (!phpOpt) {
        std::cout << "\n  " << c.red() << c.bold() << "[GAGAL] PHP tidak ditemukan di laptop ini." << c.reset() << "\n";
        std::cout << "  Pastikan instalasi DimPOS lengkap (folder 'php') atau Laragon/XAMPP sudah terpasang.\n";
        pauseBeforeExit(!selfTestMode);
        return 1;
    }
    fs::path phpExe = *phpOpt;
    fs::path phpIni = phpExe.parent_path() / L"php.ini";
    std::error_code iniEc;
    std::wstring iniArg = fs::exists(phpIni, iniEc) ? (L" -c \"" + phpIni.wstring() + L"\"") : L"";

    // Pastikan storage symlink tersedia (penting pada instalasi baru di PC kasir)
    std::error_code stEc;
    if (!fs::exists(projectRoot / L"public" / L"storage", stEc) &&
        fs::exists(projectRoot / L"storage" / L"app" / L"public", stEc)) {
        std::wstring linkCmd = L"\"" + phpExe.wstring() + L"\"" + iniArg + L" artisan storage:link --no-interaction";
        std::vector<wchar_t> linkBuf(linkCmd.begin(), linkCmd.end());
        linkBuf.push_back(L'\0');
        STARTUPINFOW lsi{};
        lsi.cb = sizeof(lsi);
        PROCESS_INFORMATION lpi{};
        if (CreateProcessW(phpExe.c_str(), linkBuf.data(), nullptr, nullptr, FALSE, CREATE_NO_WINDOW, nullptr, projectRoot.c_str(), &lsi, &lpi)) {
            WaitForSingleObject(lpi.hProcess, 5000);
            CloseHandle(lpi.hProcess);
            CloseHandle(lpi.hThread);
        }
    }

    std::cout << "\n  " << c.dim() << "Menyalakan server kasir DimPOS, mohon tunggu sebentar..." << c.reset() << std::flush;

    // Buat Job Object agar child php.exe otomatis mati saat jendela launcher ditutup
    UniqueHandle job(CreateJobObjectW(nullptr, nullptr));
    if (job) {
        JOBOBJECT_EXTENDED_LIMIT_INFORMATION jeli{};
        jeli.BasicLimitInformation.LimitFlags = JOB_OBJECT_LIMIT_KILL_ON_JOB_CLOSE;
        SetInformationJobObject(job.h, JobObjectExtendedLimitInformation, &jeli, sizeof(jeli));
    }

    // Arahkan stdin/stdout/stderr child PHP ke NUL agar terminal tetap bersih & ramah kasir
    SECURITY_ATTRIBUTES sa{};
    sa.nLength = sizeof(sa);
    sa.bInheritHandle = TRUE;
    UniqueHandle nulHandle(CreateFileW(L"NUL", GENERIC_READ | GENERIC_WRITE, FILE_SHARE_WRITE | FILE_SHARE_READ, &sa, OPEN_EXISTING, 0, nullptr));

    STARTUPINFOW si{};
    si.cb = sizeof(si);
    if (nulHandle) {
        si.dwFlags = STARTF_USESTDHANDLES;
        si.hStdInput  = nulHandle.h;
        si.hStdOutput = nulHandle.h;
        si.hStdError  = nulHandle.h;
    }

    // Jalankan server built-in PHP langsung dengan router Laravel agar startup instan (<300ms)
    // dan proses langsung mati bersih saat jendela ditutup (via Job Object).
    fs::path laravelRouter = projectRoot / L"vendor" / L"laravel" / L"framework" / L"src" / L"Illuminate" / L"Foundation" / L"resources" / L"server.php";
    std::error_code ec;
    std::wstring cmdLine;
    fs::path childWorkDir = projectRoot;
    if (fs::exists(laravelRouter, ec)) {
        childWorkDir = projectRoot / L"public";
        cmdLine = L"\"" + phpExe.wstring() + L"\"" + iniArg + L" -S 0.0.0.0:" + std::to_wstring(kPort) +
                  L" -t \"" + childWorkDir.wstring() + L"\" \"" + laravelRouter.wstring() + L"\"";
    } else {
        cmdLine = L"\"" + phpExe.wstring() + L"\"" + iniArg + L" artisan serve --host=0.0.0.0 --port=" + std::to_wstring(kPort);
    }
    std::vector<wchar_t> mutableCmd(cmdLine.begin(), cmdLine.end());
    mutableCmd.push_back(L'\0');

    PROCESS_INFORMATION pi{};
    BOOL created = CreateProcessW(
        phpExe.c_str(),
        mutableCmd.data(),
        nullptr,
        nullptr,
        TRUE,
        CREATE_SUSPENDED,
        nullptr,
        childWorkDir.c_str(),
        &si,
        &pi
    );

    if (!created) {
        std::cout << "\n\n  " << c.red() << c.bold() << "[GAGAL] Tidak bisa menjalankan server PHP (kode: " << GetLastError() << ")." << c.reset() << "\n";
        pauseBeforeExit(!selfTestMode);
        return 1;
    }

    UniqueHandle procHandle(pi.hProcess);
    UniqueHandle threadHandle(pi.hThread);

    if (job) {
        AssignProcessToJobObject(job.h, procHandle.h);
        g_jobForCtrl = job.h;
    }
    SetConsoleCtrlHandler(consoleCtrlHandler, TRUE);
    ResumeThread(threadHandle.h);

    // Tunggu sampai port 8000 benar-benar siap menerima koneksi (maks 10 detik)
    bool ready = false;
    for (int i = 0; i < 65; ++i) {
        if (WaitForSingleObject(procHandle.h, 0) == WAIT_OBJECT_0) {
            break; // PHP berhenti terlalu cepat
        }
        if (isPortListening(kPort, 150)) {
            ready = true;
            break;
        }
        std::this_thread::sleep_for(std::chrono::milliseconds(150));
    }

    if (!ready) {
        std::cout << "\n\n  " << c.red() << c.bold() << "[GAGAL] Server DimPOS gagal menyala di port " << kPort << "." << c.reset() << "\n";
        std::cout << "  Cek apakah database / file .env sudah siap atau port 8000 dipakai aplikasi lain.\n";
        if (job) TerminateJobObject(job.h, 1);
        pauseBeforeExit(!selfTestMode);
        return 1;
    }

    std::cout << "\r                                                              \r";
    printReadyDashboard(c, lans, false);

    if (openBrowser) {
        openDimPosInBrowser(localUrl);
    }

    if (selfTestMode) {
        std::cout << "\n  [SELF-TEST] Server aktif & terverifikasi. Mematikan server uji...\n";
        if (job) TerminateJobObject(job.h, 0);
        WaitForSingleObject(procHandle.h, 3000);
        return 0;
    }

    // Tunggu sampai server berhenti atau pengguna menekan Ctrl+C / menutup jendela
    WaitForSingleObject(procHandle.h, INFINITE);

    if (g_stopRequested.load()) {
        std::cout << "\n  " << c.yellow() << "Server DimPOS telah dimatikan dengan aman. Sampai jumpa!" << c.reset() << "\n";
    } else {
        std::cout << "\n  " << c.yellow() << "Server DimPOS berhenti berjalan." << c.reset() << "\n";
        pauseBeforeExit(true);
    }
    return 0;
}
