; Inno Setup 6 Script — DimPOS Standalone Windows Installer (Cemil.Land)
; Menghasilkan 1 file Setup-DimPOS.exe lengkap dengan PHP 8.4 portable + DimPOS Laravel 13.

#ifndef StageDir
  #define StageDir "stage"
#endif
#ifndef OutDir
  #define OutDir "dist"
#endif

[Setup]
AppId={{8F6C2B4E-7D42-4B9A-9A31-5E8C3B2D1F02}
AppName=DimPOS — Kasir Cemil.Land
AppVersion=1.0.0
AppVerName=DimPOS 1.0.0 (Cemil.Land)
AppPublisher=Kelompok 2 — Teknik Komputer UNSOED
AppPublisherURL=https://github.com/apipippp/dimpos-laravel
AppSupportURL=https://github.com/apipippp/dimpos-laravel
DefaultDirName={localappdata}\DimPOS
DefaultGroupName=DimPOS — Cemil.Land
DisableProgramGroupPage=yes
DisableDirPage=no
AllowNoIcons=yes
PrivilegesRequired=lowest
PrivilegesRequiredOverridesAllowed=dialog
OutputDir={#OutDir}
OutputBaseFilename=Setup-DimPOS
SetupIconFile=..\launcher\dimpos.ico
UninstallDisplayIcon={app}\DimPOS.exe
UninstallDisplayName=DimPOS — Kasir Cemil.Land
WizardStyle=modern
WizardImageFile=wizard_large.bmp
WizardSmallImageFile=wizard_small.bmp
Compression=lzma2/fast
SolidCompression=yes
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible

[Languages]
Name: "indonesian"; MessagesFile: "compiler:Default.isl"

[Messages]
WelcomeLabel1=Selamat Datang di Pemasangan [name]
WelcomeLabel2=Program ini akan memasang [name/ver] (lengkap dengan server lokal offline PHP 8.4 & database) ke komputer kasir Anda.%n%nTidak memerlukan koneksi internet, Laragon, atau XAMPP terpisah.%n%nKlik Lanjut (Next) untuk melanjutkan pemasangan.
WizardSelectDir=Pilih Lokasi Pemasangan
SelectDirDesc=Di folder mana DimPOS akan dipasang?
SelectDirLabel3=Setup akan memasang DimPOS ke folder berikut.
SelectDirBrowseLabel=Untuk melanjutkan, klik Next. Jika ingin memilih folder lain (misal C:\DimPOS atau D:\DimPOS), klik Browse.
WizardSelectTasks=Pilih Tugas Tambahan
SelectTasksDesc=Tugas tambahan apa yang ingin Anda aktifkan?
SelectTasksLabel2=Pilih opsi tambahan saat memasang DimPOS, lalu klik Next.
FinishedHeadingLabel=Pemasangan DimPOS Selesai
FinishedLabelNoIcons=DimPOS telah terpasang di komputer Anda.
FinishedLabel=DimPOS telah terpasang dan siap digunakan. Klik ganda ikon DimPOS di Desktop kapan saja untuk menyalakan server kasir dan membuka aplikasi.

[Tasks]
Name: "desktopicon"; Description: "Buat ikon shortcut DimPOS di Desktop"; GroupDescription: "Shortcut Aplikasi:"
Name: "autorun"; Description: "Jalankan DimPOS otomatis setiap kali Windows menyala"; GroupDescription: "Opsi Startup (Opsional):"; Flags: unchecked

[Files]
Source: "{#StageDir}\*"; DestDir: "{app}"; Flags: ignoreversion recursesubdirs createallsubdirs

[Icons]
Name: "{group}\DimPOS — Kasir Cemil.Land"; Filename: "{app}\DimPOS.exe"; WorkingDir: "{app}"; IconFilename: "{app}\DimPOS.exe"
Name: "{group}\Uninstall DimPOS"; Filename: "{uninstallexe}"
Name: "{autodesktop}\DimPOS — Kasir Cemil.Land"; Filename: "{app}\DimPOS.exe"; WorkingDir: "{app}"; IconFilename: "{app}\DimPOS.exe"; Tasks: desktopicon

[Registry]
Root: HKCU; Subkey: "Software\Microsoft\Windows\CurrentVersion\Run"; ValueType: string; ValueName: "DimPOS"; ValueData: """{app}\DimPOS.exe"""; Flags: uninsdeletevalue; Tasks: autorun

[Run]
Filename: "{app}\php\php.exe"; Parameters: "-c ""{app}\php\php.ini"" artisan storage:link --force --no-interaction"; WorkingDir: "{app}"; Flags: runhidden waituntilterminated; StatusMsg: "Menghubungkan folder gambar menu..."
Filename: "{app}\php\php.exe"; Parameters: "-c ""{app}\php\php.ini"" artisan optimize:clear --no-interaction"; WorkingDir: "{app}"; Flags: runhidden waituntilterminated; StatusMsg: "Menyiapkan konfigurasi awal DimPOS..."
Filename: "{app}\DimPOS.exe"; Description: "Jalankan DimPOS sekarang"; WorkingDir: "{app}"; Flags: nowait postinstall skipifsilent
