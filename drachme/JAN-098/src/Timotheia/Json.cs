using System;
using System.Collections;
using System.Collections.Generic;
using System.Globalization;
using System.Text;

namespace Timotheia
{
    /// <summary>
    /// Minimal JSON reader/writer with no package dependencies.
    ///
    /// Values map to Dictionary&lt;string, object?&gt;, List&lt;object?&gt;,
    /// string, bool, null and <see cref="JsonNumber"/>. Numbers keep their
    /// raw text, so a value never passes through a double and unknown
    /// fields survive a round-trip untouched.
    /// </summary>
    public static class Json
    {
        public static object? Parse(string text)
        {
            if (text == null) throw new ArgumentNullException(nameof(text));
            var parser = new Parser(text);
            object? value = parser.ReadValue();
            parser.SkipWhitespace();
            if (!parser.AtEnd)
            {
                throw new ArgumentException("trailing characters after JSON value");
            }
            return value;
        }

        public static Dictionary<string, object?> ParseObject(string text)
        {
            object? value = Parse(text);
            if (value is Dictionary<string, object?> map) return map;
            throw new ArgumentException("expected a JSON object");
        }

        public static string Stringify(object? value)
        {
            var sb = new StringBuilder();
            Write(sb, value);
            return sb.ToString();
        }

        private static void Write(StringBuilder sb, object? value)
        {
            switch (value)
            {
                case null:
                    sb.Append("null");
                    return;
                case string s:
                    WriteString(sb, s);
                    return;
                case bool b:
                    sb.Append(b ? "true" : "false");
                    return;
                case JsonNumber n:
                    sb.Append(n.Raw);
                    return;
                case decimal d:
                    sb.Append(d.ToString(CultureInfo.InvariantCulture));
                    return;
                case int i:
                    sb.Append(i.ToString(CultureInfo.InvariantCulture));
                    return;
                case long l:
                    sb.Append(l.ToString(CultureInfo.InvariantCulture));
                    return;
                case IDictionary dict:
                    sb.Append('{');
                    bool firstEntry = true;
                    foreach (DictionaryEntry entry in dict)
                    {
                        if (!firstEntry) sb.Append(',');
                        firstEntry = false;
                        WriteString(sb, Convert.ToString(entry.Key, CultureInfo.InvariantCulture) ?? "");
                        sb.Append(':');
                        Write(sb, entry.Value);
                    }
                    sb.Append('}');
                    return;
                case IEnumerable items:
                    sb.Append('[');
                    bool firstItem = true;
                    foreach (object? item in items)
                    {
                        if (!firstItem) sb.Append(',');
                        firstItem = false;
                        Write(sb, item);
                    }
                    sb.Append(']');
                    return;
                default:
                    throw new ArgumentException("cannot stringify " + value.GetType().FullName);
            }
        }

        private static void WriteString(StringBuilder sb, string s)
        {
            sb.Append('"');
            foreach (char c in s)
            {
                switch (c)
                {
                    case '"': sb.Append("\\\""); break;
                    case '\\': sb.Append("\\\\"); break;
                    case '\b': sb.Append("\\b"); break;
                    case '\f': sb.Append("\\f"); break;
                    case '\n': sb.Append("\\n"); break;
                    case '\r': sb.Append("\\r"); break;
                    case '\t': sb.Append("\\t"); break;
                    default:
                        if (c < 0x20)
                        {
                            sb.Append("\\u").Append(((int)c).ToString("x4", CultureInfo.InvariantCulture));
                        }
                        else
                        {
                            sb.Append(c);
                        }
                        break;
                }
            }
            sb.Append('"');
        }

        private sealed class Parser
        {
            private readonly string _text;
            private int _pos;

            internal Parser(string text)
            {
                _text = text;
            }

            internal bool AtEnd => _pos >= _text.Length;

            internal void SkipWhitespace()
            {
                while (_pos < _text.Length && " \t\r\n".IndexOf(_text[_pos]) >= 0) _pos++;
            }

            internal object? ReadValue()
            {
                SkipWhitespace();
                if (AtEnd) throw new ArgumentException("unexpected end of JSON");
                char c = _text[_pos];
                switch (c)
                {
                    case '{': return ReadObject();
                    case '[': return ReadArray();
                    case '"': return ReadString();
                    case 't': Expect("true"); return true;
                    case 'f': Expect("false"); return false;
                    case 'n': Expect("null"); return null;
                    default:
                        if (c == '-' || (c >= '0' && c <= '9')) return ReadNumber();
                        throw new ArgumentException("unexpected character '" + c + "' in JSON");
                }
            }

            private Dictionary<string, object?> ReadObject()
            {
                var map = new Dictionary<string, object?>();
                _pos++; // {
                SkipWhitespace();
                if (!AtEnd && _text[_pos] == '}') { _pos++; return map; }
                while (true)
                {
                    SkipWhitespace();
                    if (AtEnd || _text[_pos] != '"') throw new ArgumentException("expected object key");
                    string key = ReadString();
                    SkipWhitespace();
                    if (AtEnd || _text[_pos] != ':') throw new ArgumentException("expected ':' in object");
                    _pos++;
                    map[key] = ReadValue();
                    SkipWhitespace();
                    if (AtEnd) throw new ArgumentException("unterminated object");
                    if (_text[_pos] == '}') { _pos++; return map; }
                    if (_text[_pos] != ',') throw new ArgumentException("expected ',' in object");
                    _pos++;
                }
            }

            private List<object?> ReadArray()
            {
                var list = new List<object?>();
                _pos++; // [
                SkipWhitespace();
                if (!AtEnd && _text[_pos] == ']') { _pos++; return list; }
                while (true)
                {
                    list.Add(ReadValue());
                    SkipWhitespace();
                    if (AtEnd) throw new ArgumentException("unterminated array");
                    if (_text[_pos] == ']') { _pos++; return list; }
                    if (_text[_pos] != ',') throw new ArgumentException("expected ',' in array");
                    _pos++;
                }
            }

            private string ReadString()
            {
                var sb = new StringBuilder();
                _pos++; // opening quote
                while (true)
                {
                    if (AtEnd) throw new ArgumentException("unterminated string");
                    char c = _text[_pos++];
                    if (c == '"') return sb.ToString();
                    if (c != '\\') { sb.Append(c); continue; }
                    if (AtEnd) throw new ArgumentException("unterminated escape");
                    char e = _text[_pos++];
                    switch (e)
                    {
                        case '"': sb.Append('"'); break;
                        case '\\': sb.Append('\\'); break;
                        case '/': sb.Append('/'); break;
                        case 'b': sb.Append('\b'); break;
                        case 'f': sb.Append('\f'); break;
                        case 'n': sb.Append('\n'); break;
                        case 'r': sb.Append('\r'); break;
                        case 't': sb.Append('\t'); break;
                        case 'u':
                            if (_pos + 4 > _text.Length) throw new ArgumentException("bad unicode escape");
                            string hex = _text.Substring(_pos, 4);
                            _pos += 4;
                            if (!int.TryParse(hex, NumberStyles.HexNumber, CultureInfo.InvariantCulture, out int code))
                            {
                                throw new ArgumentException("bad unicode escape");
                            }
                            sb.Append((char)code);
                            break;
                        default:
                            throw new ArgumentException("bad escape '\\" + e + "'");
                    }
                }
            }

            private JsonNumber ReadNumber()
            {
                int start = _pos;
                if (!AtEnd && _text[_pos] == '-') _pos++;
                while (!AtEnd && char.IsDigit(_text[_pos])) _pos++;
                if (!AtEnd && _text[_pos] == '.')
                {
                    _pos++;
                    if (AtEnd || !char.IsDigit(_text[_pos])) throw new ArgumentException("bad number");
                    while (!AtEnd && char.IsDigit(_text[_pos])) _pos++;
                }
                if (!AtEnd && (_text[_pos] == 'e' || _text[_pos] == 'E'))
                {
                    _pos++;
                    if (!AtEnd && (_text[_pos] == '+' || _text[_pos] == '-')) _pos++;
                    if (AtEnd || !char.IsDigit(_text[_pos])) throw new ArgumentException("bad number");
                    while (!AtEnd && char.IsDigit(_text[_pos])) _pos++;
                }
                string raw = _text.Substring(start, _pos - start);
                if (raw.Length == 0 || raw == "-") throw new ArgumentException("bad number");
                return new JsonNumber(raw);
            }

            private void Expect(string literal)
            {
                if (_pos + literal.Length > _text.Length ||
                    string.CompareOrdinal(_text, _pos, literal, 0, literal.Length) != 0)
                {
                    throw new ArgumentException("expected " + literal);
                }
                _pos += literal.Length;
            }
        }
    }

    /// <summary>A JSON number kept as its raw text: no double, no rounding.</summary>
    public sealed class JsonNumber : IEquatable<JsonNumber>
    {
        public string Raw { get; }

        public JsonNumber(string raw)
        {
            Raw = raw ?? throw new ArgumentNullException(nameof(raw));
        }

        public decimal ToDecimal() => decimal.Parse(Raw, NumberStyles.Float, CultureInfo.InvariantCulture);

        public override string ToString() => Raw;

        public bool Equals(JsonNumber? other) => other != null && Raw == other.Raw;

        public override bool Equals(object? obj) => Equals(obj as JsonNumber);

        public override int GetHashCode() => Raw.GetHashCode();
    }
}
