using System;
using System.Diagnostics;
using System.Drawing;
using System.Drawing.Drawing2D;
using System.IO;
using System.Net;
using System.Runtime.InteropServices;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;
using Microsoft.Web.WebView2.Core;
using Microsoft.Web.WebView2.WinForms;

namespace ChamaOwnerBackupConsole
{
    internal static class Program
    {
        [STAThread]
        private static void Main()
        {
            NativeMethods.SetCurrentProcessExplicitAppUserModelID("ChamaManager.OwnerBackupConsole");
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new OwnerConsoleForm());
        }
    }

    internal sealed class OwnerConsoleForm : Form
    {
        private const string HostName = "127.0.0.1";
        private const int Port = 8765;
        private static readonly string ConsoleUrl = "http://" + HostName + ":" + Port + "/settings#system-backups";

        private WebView2 webView;
        private ToolStripButton backButton;
        private ToolStripButton forwardButton;
        private ToolStripButton reloadButton;
        private ToolStripButton homeButton;
        private ToolStripButton openBrowserButton;
        private ToolStripStatusLabel statusLabel;
        private Panel webHost;

        public OwnerConsoleForm()
        {
            Text = "Chama Owner Backup Console";
            StartPosition = FormStartPosition.CenterScreen;
            Width = 1366;
            Height = 768;
            MinimumSize = new System.Drawing.Size(1024, 640);
        }

        protected override void OnLoad(EventArgs e)
        {
            base.OnLoad(e);

            try
            {
                BuildConsoleShell();
                OwnerConsoleServer.EnsureRunning();
                InitializeWebViewAsync();
            }
            catch (Exception exception)
            {
                MessageBox.Show(
                    exception.Message,
                    "Chama Owner Backup Console",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Error
                );
                Close();
            }
        }

        private async void InitializeWebViewAsync()
        {
            try
            {
                webView = new WebView2();
                webView.Dock = DockStyle.Fill;
                webHost.Controls.Add(webView);

                string userDataFolder = Path.Combine(OwnerConsoleServer.ProjectRoot, "storage", "owner-console-webview");
                Directory.CreateDirectory(userDataFolder);

                CoreWebView2Environment environment = await CoreWebView2Environment.CreateAsync(null, userDataFolder);
                await webView.EnsureCoreWebView2Async(environment);
                webView.CoreWebView2.Settings.AreDefaultContextMenusEnabled = true;
                webView.CoreWebView2.Settings.AreDevToolsEnabled = false;
                webView.CoreWebView2.DownloadStarting += HandleDownloadStarting;
                webView.CoreWebView2.HistoryChanged += HandleHistoryChanged;
                webView.CoreWebView2.NavigationStarting += HandleNavigationStarting;
                webView.CoreWebView2.NavigationCompleted += HandleNavigationCompleted;
                webView.Source = new Uri(ConsoleUrl);
                UpdateNavigationControls();
            }
            catch (Exception exception)
            {
                MessageBox.Show(
                    "Unable to start the embedded browser. Make sure Microsoft Edge WebView2 Runtime is installed.\n\n" + exception.Message,
                    "Chama Owner Backup Console",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Error
                );
                Close();
            }
        }

        private void BuildConsoleShell()
        {
            BackColor = Color.FromArgb(9, 21, 34);

            TableLayoutPanel consoleShell = new TableLayoutPanel();
            consoleShell.Dock = DockStyle.Fill;
            consoleShell.ColumnCount = 1;
            consoleShell.RowCount = 3;
            consoleShell.BackColor = BackColor;
            consoleShell.Margin = Padding.Empty;
            consoleShell.Padding = Padding.Empty;
            consoleShell.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100F));
            consoleShell.RowStyles.Add(new RowStyle(SizeType.Absolute, 46F));
            consoleShell.RowStyles.Add(new RowStyle(SizeType.Percent, 100F));
            consoleShell.RowStyles.Add(new RowStyle(SizeType.Absolute, 22F));

            ToolStrip navigationBar = new ToolStrip();
            navigationBar.Dock = DockStyle.Top;
            navigationBar.GripStyle = ToolStripGripStyle.Hidden;
            navigationBar.CanOverflow = true;
            navigationBar.AutoSize = false;
            navigationBar.Height = 46;
            navigationBar.Padding = new Padding(10, 6, 10, 6);
            navigationBar.BackColor = Color.FromArgb(11, 30, 48);
            navigationBar.ForeColor = Color.FromArgb(232, 240, 248);
            navigationBar.Renderer = new ConsoleToolStripRenderer();

            backButton = CreateNavigationButton(ConsoleControlIcon.Back, "Back", "Go to the previous page", HandleBackClick);
            forwardButton = CreateNavigationButton(ConsoleControlIcon.Forward, "Forward", "Go to the next page", HandleForwardClick);
            reloadButton = CreateNavigationButton(ConsoleControlIcon.Reload, "Reload", "Reload the current page", HandleReloadClick);
            homeButton = CreateNavigationButton(ConsoleControlIcon.Home, "Backups", "Return to the backup control centre", HandleHomeClick);
            openBrowserButton = CreateNavigationButton(ConsoleControlIcon.OpenBrowser, "Open browser", "Open the current page in your default browser", HandleOpenBrowserClick);
            openBrowserButton.Alignment = ToolStripItemAlignment.Right;

            ToolStripLabel titleLabel = new ToolStripLabel();
            titleLabel.Text = "Chama Admin Console";
            titleLabel.Font = new Font(Font, FontStyle.Bold);
            titleLabel.ForeColor = Color.FromArgb(153, 246, 228);
            titleLabel.Margin = new Padding(12, 0, 0, 0);
            titleLabel.ToolTipText = "Local administrator workspace";

            navigationBar.Items.Add(backButton);
            navigationBar.Items.Add(forwardButton);
            navigationBar.Items.Add(reloadButton);
            navigationBar.Items.Add(homeButton);
            navigationBar.Items.Add(new ToolStripSeparator());
            navigationBar.Items.Add(titleLabel);
            navigationBar.Items.Add(openBrowserButton);

            StatusStrip statusBar = new StatusStrip();
            statusBar.Dock = DockStyle.Bottom;
            statusBar.SizingGrip = false;
            statusBar.BackColor = Color.FromArgb(11, 30, 48);
            statusBar.ForeColor = Color.FromArgb(169, 187, 207);
            statusBar.Renderer = new ConsoleToolStripRenderer();

            statusLabel = new ToolStripStatusLabel();
            statusLabel.Spring = true;
            statusLabel.TextAlign = ContentAlignment.MiddleLeft;
            statusLabel.Text = "Starting local administrator workspace...";
            statusLabel.ToolTipText = statusLabel.Text;
            statusBar.Items.Add(statusLabel);

            webHost = new Panel();
            webHost.Dock = DockStyle.Fill;
            webHost.BackColor = Color.FromArgb(9, 21, 34);

            consoleShell.Controls.Add(navigationBar, 0, 0);
            consoleShell.Controls.Add(webHost, 0, 1);
            consoleShell.Controls.Add(statusBar, 0, 2);
            Controls.Add(consoleShell);
        }

        private ToolStripButton CreateNavigationButton(ConsoleControlIcon icon, string accessibleName, string toolTip, EventHandler clickHandler)
        {
            ToolStripButton button = new ToolStripButton();
            button.AccessibleName = accessibleName;
            button.AccessibleDescription = toolTip;
            button.Image = CreateNavigationIcon(icon);
            button.DisplayStyle = ToolStripItemDisplayStyle.Image;
            button.ImageScaling = ToolStripItemImageScaling.None;
            button.AutoToolTip = false;
            button.ToolTipText = toolTip;
            button.AutoSize = false;
            button.Size = new Size(36, 32);
            button.Margin = new Padding(2, 0, 2, 0);
            button.Padding = Padding.Empty;
            button.Click += clickHandler;

            return button;
        }

        private static Image CreateNavigationIcon(ConsoleControlIcon icon)
        {
            Bitmap bitmap = new Bitmap(18, 18);

            using (Graphics graphics = Graphics.FromImage(bitmap))
            using (Pen pen = new Pen(Color.FromArgb(232, 240, 248), 1.8F))
            {
                graphics.SmoothingMode = SmoothingMode.AntiAlias;
                graphics.Clear(Color.Transparent);
                pen.StartCap = LineCap.Round;
                pen.EndCap = LineCap.Round;
                pen.LineJoin = LineJoin.Round;

                switch (icon)
                {
                    case ConsoleControlIcon.Back:
                        DrawArrow(graphics, pen, false);
                        break;
                    case ConsoleControlIcon.Forward:
                        DrawArrow(graphics, pen, true);
                        break;
                    case ConsoleControlIcon.Reload:
                        graphics.DrawArc(pen, 3.5F, 3.5F, 11F, 11F, -45F, 290F);
                        graphics.DrawLine(pen, 13F, 3.4F, 15.6F, 3.8F);
                        graphics.DrawLine(pen, 15.6F, 3.8F, 14.6F, 6.3F);
                        break;
                    case ConsoleControlIcon.Home:
                        DrawHomeIcon(graphics, pen);
                        break;
                    case ConsoleControlIcon.OpenBrowser:
                        DrawOpenBrowserIcon(graphics, pen);
                        break;
                }
            }

            return bitmap;
        }

        private static void DrawArrow(Graphics graphics, Pen pen, bool isForward)
        {
            float direction = isForward ? 1F : -1F;
            float arrowPoint = isForward ? 14F : 4F;
            float arrowTail = isForward ? 4F : 14F;

            graphics.DrawLine(pen, arrowTail, 9F, arrowPoint, 9F);
            graphics.DrawLine(pen, arrowPoint, 9F, arrowPoint - (direction * 4F), 5F);
            graphics.DrawLine(pen, arrowPoint, 9F, arrowPoint - (direction * 4F), 13F);
        }

        private static void DrawHomeIcon(Graphics graphics, Pen pen)
        {
            graphics.DrawLine(pen, 3F, 8.5F, 9F, 3.5F);
            graphics.DrawLine(pen, 9F, 3.5F, 15F, 8.5F);
            graphics.DrawLine(pen, 5F, 7.5F, 5F, 14.5F);
            graphics.DrawLine(pen, 5F, 14.5F, 13F, 14.5F);
            graphics.DrawLine(pen, 13F, 14.5F, 13F, 7.5F);
            graphics.DrawLine(pen, 8F, 14.5F, 8F, 10.5F);
            graphics.DrawLine(pen, 8F, 10.5F, 10F, 10.5F);
            graphics.DrawLine(pen, 10F, 10.5F, 10F, 14.5F);
        }

        private static void DrawOpenBrowserIcon(Graphics graphics, Pen pen)
        {
            graphics.DrawRectangle(pen, 3.5F, 6F, 8.5F, 8.5F);
            graphics.DrawLine(pen, 8F, 10F, 14.5F, 3.5F);
            graphics.DrawLine(pen, 10.5F, 3.5F, 14.5F, 3.5F);
            graphics.DrawLine(pen, 14.5F, 3.5F, 14.5F, 7.5F);
        }

        private void HandleBackClick(object sender, EventArgs e)
        {
            if (webView != null && webView.CoreWebView2 != null && webView.CoreWebView2.CanGoBack)
            {
                webView.CoreWebView2.GoBack();
            }
        }

        private void HandleForwardClick(object sender, EventArgs e)
        {
            if (webView != null && webView.CoreWebView2 != null && webView.CoreWebView2.CanGoForward)
            {
                webView.CoreWebView2.GoForward();
            }
        }

        private void HandleReloadClick(object sender, EventArgs e)
        {
            if (webView != null && webView.CoreWebView2 != null)
            {
                webView.CoreWebView2.Reload();
            }
        }

        private void HandleHomeClick(object sender, EventArgs e)
        {
            if (webView != null)
            {
                webView.Source = new Uri(ConsoleUrl);
            }
        }

        private void HandleOpenBrowserClick(object sender, EventArgs e)
        {
            string currentUrl = webView != null && webView.Source != null
                ? webView.Source.AbsoluteUri
                : ConsoleUrl;

            try
            {
                ProcessStartInfo startInfo = new ProcessStartInfo();
                startInfo.FileName = currentUrl;
                startInfo.UseShellExecute = true;
                Process.Start(startInfo);
            }
            catch (Exception exception)
            {
                MessageBox.Show(
                    "Unable to open the browser.\n\n" + exception.Message,
                    "Chama Owner Backup Console",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Error
                );
            }
        }

        private void HandleHistoryChanged(object sender, object e)
        {
            UpdateNavigationControls();
        }

        private void HandleNavigationStarting(object sender, CoreWebView2NavigationStartingEventArgs e)
        {
            SetStatus("Loading " + GetDisplayUrl(e.Uri));
        }

        private void HandleNavigationCompleted(object sender, CoreWebView2NavigationCompletedEventArgs e)
        {
            SetStatus(e.IsSuccess ? "Ready" : "Navigation could not be completed");
            UpdateNavigationControls();
        }

        private void UpdateNavigationControls()
        {
            bool isReady = webView != null && webView.CoreWebView2 != null;

            if (backButton != null)
            {
                backButton.Enabled = isReady && webView.CoreWebView2.CanGoBack;
            }

            if (forwardButton != null)
            {
                forwardButton.Enabled = isReady && webView.CoreWebView2.CanGoForward;
            }

            if (reloadButton != null)
            {
                reloadButton.Enabled = isReady;
            }

            if (homeButton != null)
            {
                homeButton.Enabled = isReady;
            }

            if (openBrowserButton != null)
            {
                openBrowserButton.Enabled = isReady;
            }
        }

        private void SetStatus(string message)
        {
            if (statusLabel == null)
            {
                return;
            }

            statusLabel.Text = message;
            statusLabel.ToolTipText = message;
        }

        private static string GetDisplayUrl(string value)
        {
            if (string.IsNullOrWhiteSpace(value))
            {
                return "page";
            }

            Uri uri;

            if (Uri.TryCreate(value, UriKind.Absolute, out uri))
            {
                return uri.Host + uri.PathAndQuery;
            }

            return value;
        }

        private void HandleDownloadStarting(object sender, CoreWebView2DownloadStartingEventArgs e)
        {
            if (e == null || e.DownloadOperation == null)
            {
                return;
            }

            string suggestedName = SanitizeFileName(GetSuggestedFileName(e.DownloadOperation.Uri, e.ResultFilePath));

            using (SaveFileDialog saveFileDialog = new SaveFileDialog())
            {
                saveFileDialog.Title = "Save download";
                saveFileDialog.FileName = suggestedName;
                saveFileDialog.InitialDirectory = Environment.GetFolderPath(Environment.SpecialFolder.UserProfile);
                saveFileDialog.OverwritePrompt = true;
                saveFileDialog.RestoreDirectory = true;

                if (saveFileDialog.ShowDialog(this) != DialogResult.OK || string.IsNullOrWhiteSpace(saveFileDialog.FileName))
                {
                    e.Cancel = true;
                    return;
                }

                e.ResultFilePath = saveFileDialog.FileName;
            }
        }

        private static string GetSuggestedFileName(string downloadUri, string currentResultFilePath)
        {
            string candidate = string.Empty;

            if (!string.IsNullOrWhiteSpace(currentResultFilePath))
            {
                candidate = Path.GetFileName(currentResultFilePath);
            }

            if (string.IsNullOrWhiteSpace(candidate) && !string.IsNullOrWhiteSpace(downloadUri))
            {
                Uri parsedUri;

                if (Uri.TryCreate(downloadUri, UriKind.Absolute, out parsedUri))
                {
                    candidate = Path.GetFileName(parsedUri.LocalPath);
                }
            }

            if (string.IsNullOrWhiteSpace(candidate))
            {
                candidate = "download";
            }

            return candidate;
        }

        private static string SanitizeFileName(string value)
        {
            string normalized = string.IsNullOrWhiteSpace(value) ? "download" : value.Trim();
            char[] invalidCharacters = Path.GetInvalidFileNameChars();

            foreach (char invalidCharacter in invalidCharacters)
            {
                normalized = normalized.Replace(invalidCharacter, '_');
            }

            return string.IsNullOrWhiteSpace(normalized) ? "download" : normalized;
        }
    }

    internal enum ConsoleControlIcon
    {
        Back,
        Forward,
        Reload,
        Home,
        OpenBrowser,
    }

    internal sealed class ConsoleToolStripRenderer : ToolStripProfessionalRenderer
    {
        private static readonly Color ToolbarBackground = Color.FromArgb(11, 30, 48);
        private static readonly Color ButtonHover = Color.FromArgb(20, 72, 78);
        private static readonly Color ButtonPressed = Color.FromArgb(15, 118, 110);
        private static readonly Color BorderColor = Color.FromArgb(43, 72, 96);
        private static readonly Color EnabledText = Color.FromArgb(232, 240, 248);
        private static readonly Color DisabledText = Color.FromArgb(101, 130, 155);

        public ConsoleToolStripRenderer()
        {
            RoundedEdges = false;
        }

        protected override void OnRenderToolStripBackground(ToolStripRenderEventArgs e)
        {
            e.Graphics.Clear(ToolbarBackground);
        }

        protected override void OnRenderButtonBackground(ToolStripItemRenderEventArgs e)
        {
            if (!e.Item.Enabled || (!e.Item.Selected && !e.Item.Pressed))
            {
                return;
            }

            Rectangle bounds = e.Item.Bounds;
            bounds.Inflate(-1, -4);

            using (SolidBrush brush = new SolidBrush(e.Item.Pressed ? ButtonPressed : ButtonHover))
            {
                e.Graphics.FillRectangle(brush, bounds);
            }

            using (Pen pen = new Pen(BorderColor))
            {
                e.Graphics.DrawRectangle(pen, bounds);
            }
        }

        protected override void OnRenderItemText(ToolStripItemTextRenderEventArgs e)
        {
            e.TextColor = e.Item.Enabled ? EnabledText : DisabledText;
            base.OnRenderItemText(e);
        }

        protected override void OnRenderSeparator(ToolStripSeparatorRenderEventArgs e)
        {
            Rectangle bounds = e.Item.Bounds;
            int centerX = bounds.Left + (bounds.Width / 2);

            using (Pen pen = new Pen(BorderColor))
            {
                e.Graphics.DrawLine(pen, centerX, bounds.Top + 8, centerX, bounds.Bottom - 8);
            }
        }
    }

    internal static class OwnerConsoleServer
    {
        private const string HostName = "127.0.0.1";
        private const int Port = 8765;
        private static readonly string BaseUrl = "http://" + HostName + ":" + Port + "/";

        public static string ProjectRoot
        {
            get
            {
                string executableDirectory = AppDomain.CurrentDomain.BaseDirectory;
                return Path.GetFullPath(Path.Combine(executableDirectory, ".."));
            }
        }

        public static void EnsureRunning()
        {
            if (IsRunning())
            {
                return;
            }

            string phpExe = @"C:\xampp\php\php.exe";
            string routerScript = Path.Combine(ProjectRoot, "scripts", "owner_console_router.php");
            string logDirectory = Path.Combine(ProjectRoot, "storage", "logs");
            string serverLog = Path.Combine(logDirectory, "owner-console-app-server.log");
            string serverErrorLog = Path.Combine(logDirectory, "owner-console-app-server-error.log");

            if (!File.Exists(phpExe))
            {
                throw new FileNotFoundException("PHP executable not found.", phpExe);
            }

            if (!File.Exists(routerScript))
            {
                throw new FileNotFoundException("Owner console router not found.", routerScript);
            }

            Directory.CreateDirectory(logDirectory);

            ProcessStartInfo startInfo = new ProcessStartInfo();
            startInfo.FileName = phpExe;
            startInfo.Arguments = "-S " + HostName + ":" + Port + " \"" + routerScript + "\"";
            startInfo.WorkingDirectory = ProjectRoot;
            startInfo.UseShellExecute = false;
            startInfo.CreateNoWindow = true;
            startInfo.WindowStyle = ProcessWindowStyle.Hidden;
            startInfo.RedirectStandardOutput = true;
            startInfo.RedirectStandardError = true;

            Process serverProcess = Process.Start(startInfo);

            if (serverProcess == null)
            {
                throw new InvalidOperationException("Unable to start the owner console server process.");
            }

            Task.Run(() => AppendOutputToLog(serverProcess.StandardOutput, serverLog));
            Task.Run(() => AppendOutputToLog(serverProcess.StandardError, serverErrorLog));

            DateTime deadline = DateTime.Now.AddSeconds(12);

            while (DateTime.Now < deadline)
            {
                if (IsRunning())
                {
                    return;
                }

                Thread.Sleep(500);
            }

            throw new InvalidOperationException("The owner console server did not start. Review " + serverErrorLog + ".");
        }

        private static void AppendOutputToLog(StreamReader reader, string logPath)
        {
            try
            {
                using (StreamWriter writer = new StreamWriter(logPath, true))
                {
                    writer.AutoFlush = true;

                    string line;

                    while ((line = reader.ReadLine()) != null)
                    {
                        writer.WriteLine(line);
                    }
                }
            }
            catch
            {
                // Logging must never surface a console window or prevent startup.
            }
        }

        private static bool IsRunning()
        {
            try
            {
                HttpWebRequest request = (HttpWebRequest)WebRequest.Create(BaseUrl);
                request.Method = "GET";
                request.Timeout = 2000;
                request.AllowAutoRedirect = false;

                using (HttpWebResponse response = (HttpWebResponse)request.GetResponse())
                {
                    return (int)response.StatusCode >= 200 && (int)response.StatusCode < 500;
                }
            }
            catch
            {
                return false;
            }
        }
    }

    internal static class NativeMethods
    {
        [DllImport("shell32.dll", CharSet = CharSet.Unicode, SetLastError = true)]
        public static extern int SetCurrentProcessExplicitAppUserModelID(string appId);
    }
}
