import Foundation

/// A JSON value that preserves number text exactly.
///
/// Amounts and fees in the Timotheia API must never pass through a binary
/// floating-point type, so numbers keep their original decimal spelling
/// (`2.50` stays `2.50`) and unknown response fields survive untouched
/// instead of being dropped by a rigid model type.
public enum JSONValue: Equatable {
    case null
    case bool(Bool)
    case number(String)
    case string(String)
    case array([JSONValue])
    case object([String: JSONValue])

    public var objectValue: [String: JSONValue]? {
        if case let .object(value) = self { return value }
        return nil
    }

    public var arrayValue: [JSONValue]? {
        if case let .array(value) = self { return value }
        return nil
    }

    public var stringValue: String? {
        if case let .string(value) = self { return value }
        return nil
    }

    public var boolValue: Bool? {
        if case let .bool(value) = self { return value }
        return nil
    }

    /// The exact decimal spelling of a JSON number, e.g. "2.50".
    public var numberText: String? {
        if case let .number(value) = self { return value }
        return nil
    }

    public subscript(key: String) -> JSONValue? {
        return objectValue?[key]
    }

    // ---------------------------------------------------------- serialize

    public func serialized() -> String {
        switch self {
        case .null:
            return "null"
        case let .bool(value):
            return value ? "true" : "false"
        case let .number(text):
            return text
        case let .string(value):
            return JSONValue.escape(value)
        case let .array(values):
            return "[" + values.map { $0.serialized() }.joined(separator: ",") + "]"
        case let .object(values):
            // Sorted keys: deterministic output for tests and diffs.
            let parts = values.keys.sorted().map { key in
                JSONValue.escape(key) + ":" + (values[key]?.serialized() ?? "null")
            }
            return "{" + parts.joined(separator: ",") + "}"
        }
    }

    static func escape(_ value: String) -> String {
        var out = "\""
        for scalar in value.unicodeScalars {
            switch scalar {
            case "\"": out += "\\\""
            case "\\": out += "\\\\"
            case "\n": out += "\\n"
            case "\r": out += "\\r"
            case "\t": out += "\\t"
            default:
                if scalar.value < 0x20 {
                    out += String(format: "\\u%04x", scalar.value)
                } else {
                    out.unicodeScalars.append(scalar)
                }
            }
        }
        out += "\""
        return out
    }

    // -------------------------------------------------------------- parse

    public static func parse(_ text: String) throws -> JSONValue {
        var parser = JSONParser(bytes: Array(text.utf8))
        let value = try parser.parseValue()
        parser.skipWhitespace()
        guard parser.atEnd else {
            throw TimotheiaError.invalidArgument("trailing characters after JSON value")
        }
        return value
    }
}

private struct JSONParser {
    let bytes: [UInt8]
    var index: Int = 0

    var atEnd: Bool { return index >= bytes.count }

    mutating func skipWhitespace() {
        while index < bytes.count {
            let b = bytes[index]
            if b == 0x20 || b == 0x09 || b == 0x0A || b == 0x0D {
                index += 1
            } else {
                break
            }
        }
    }

    mutating func parseValue() throws -> JSONValue {
        skipWhitespace()
        guard index < bytes.count else {
            throw TimotheiaError.invalidArgument("unexpected end of JSON")
        }
        switch bytes[index] {
        case 0x7B: return try parseObject()          // {
        case 0x5B: return try parseArray()           // [
        case 0x22: return .string(try parseString()) // "
        case 0x74: try expect("true"); return .bool(true)
        case 0x66: try expect("false"); return .bool(false)
        case 0x6E: try expect("null"); return .null
        default: return try parseNumber()
        }
    }

    mutating func expect(_ literal: String) throws {
        for byte in literal.utf8 {
            guard index < bytes.count, bytes[index] == byte else {
                throw TimotheiaError.invalidArgument("invalid JSON literal")
            }
            index += 1
        }
    }

    mutating func parseObject() throws -> JSONValue {
        index += 1 // {
        var object: [String: JSONValue] = [:]
        skipWhitespace()
        if index < bytes.count, bytes[index] == 0x7D {
            index += 1
            return .object(object)
        }
        while true {
            skipWhitespace()
            guard index < bytes.count, bytes[index] == 0x22 else {
                throw TimotheiaError.invalidArgument("object key must be a string")
            }
            let key = try parseString()
            skipWhitespace()
            guard index < bytes.count, bytes[index] == 0x3A else {
                throw TimotheiaError.invalidArgument("expected ':' in object")
            }
            index += 1
            object[key] = try parseValue()
            skipWhitespace()
            guard index < bytes.count else {
                throw TimotheiaError.invalidArgument("unterminated object")
            }
            if bytes[index] == 0x2C {
                index += 1
            } else if bytes[index] == 0x7D {
                index += 1
                return .object(object)
            } else {
                throw TimotheiaError.invalidArgument("expected ',' or '}' in object")
            }
        }
    }

    mutating func parseArray() throws -> JSONValue {
        index += 1 // [
        var array: [JSONValue] = []
        skipWhitespace()
        if index < bytes.count, bytes[index] == 0x5D {
            index += 1
            return .array(array)
        }
        while true {
            array.append(try parseValue())
            skipWhitespace()
            guard index < bytes.count else {
                throw TimotheiaError.invalidArgument("unterminated array")
            }
            if bytes[index] == 0x2C {
                index += 1
            } else if bytes[index] == 0x5D {
                index += 1
                return .array(array)
            } else {
                throw TimotheiaError.invalidArgument("expected ',' or ']' in array")
            }
        }
    }

    mutating func parseString() throws -> String {
        index += 1 // opening quote
        var result = ""
        var raw: [UInt8] = []
        func flushRaw() {
            if !raw.isEmpty {
                result += String(decoding: raw, as: UTF8.self)
                raw.removeAll()
            }
        }
        while index < bytes.count {
            let b = bytes[index]
            index += 1
            switch b {
            case 0x22: // closing quote
                flushRaw()
                return result
            case 0x5C: // backslash
                flushRaw()
                guard index < bytes.count else {
                    throw TimotheiaError.invalidArgument("unterminated escape")
                }
                let esc = bytes[index]
                index += 1
                switch esc {
                case 0x22: result += "\""
                case 0x5C: result += "\\"
                case 0x2F: result += "/"
                case 0x62: result += "\u{08}"
                case 0x66: result += "\u{0C}"
                case 0x6E: result += "\n"
                case 0x72: result += "\r"
                case 0x74: result += "\t"
                case 0x75: // \uXXXX, with surrogate-pair handling
                    let first = try parseHex4()
                    if (0xD800...0xDBFF).contains(first) {
                        guard index + 1 < bytes.count,
                              bytes[index] == 0x5C, bytes[index + 1] == 0x75 else {
                            throw TimotheiaError.invalidArgument("unpaired high surrogate")
                        }
                        index += 2
                        let second = try parseHex4()
                        guard (0xDC00...0xDFFF).contains(second) else {
                            throw TimotheiaError.invalidArgument("invalid low surrogate")
                        }
                        let combined = 0x10000 + ((first - 0xD800) << 10) + (second - 0xDC00)
                        guard let scalar = Unicode.Scalar(combined) else {
                            throw TimotheiaError.invalidArgument("invalid unicode escape")
                        }
                        result.unicodeScalars.append(scalar)
                    } else if (0xDC00...0xDFFF).contains(first) {
                        throw TimotheiaError.invalidArgument("unpaired low surrogate")
                    } else {
                        guard let scalar = Unicode.Scalar(first) else {
                            throw TimotheiaError.invalidArgument("invalid unicode escape")
                        }
                        result.unicodeScalars.append(scalar)
                    }
                default:
                    throw TimotheiaError.invalidArgument("invalid string escape")
                }
            default:
                if b < 0x20 {
                    throw TimotheiaError.invalidArgument("control character in string")
                }
                raw.append(b)
            }
        }
        throw TimotheiaError.invalidArgument("unterminated string")
    }

    mutating func parseHex4() throws -> UInt32 {
        var value: UInt32 = 0
        for _ in 0..<4 {
            guard index < bytes.count else {
                throw TimotheiaError.invalidArgument("short unicode escape")
            }
            let b = bytes[index]
            index += 1
            value <<= 4
            switch b {
            case 0x30...0x39: value += UInt32(b - 0x30)
            case 0x61...0x66: value += UInt32(b - 0x61) + 10
            case 0x41...0x46: value += UInt32(b - 0x41) + 10
            default:
                throw TimotheiaError.invalidArgument("invalid hex digit")
            }
        }
        return value
    }

    mutating func parseNumber() throws -> JSONValue {
        let start = index
        if index < bytes.count, bytes[index] == 0x2D { index += 1 } // -
        guard index < bytes.count else {
            throw TimotheiaError.invalidArgument("invalid number")
        }
        if bytes[index] == 0x30 {
            index += 1
        } else if (0x31...0x39).contains(bytes[index]) {
            while index < bytes.count, (0x30...0x39).contains(bytes[index]) {
                index += 1
            }
        } else {
            throw TimotheiaError.invalidArgument("invalid number")
        }
        if index < bytes.count, bytes[index] == 0x2E { // fraction
            index += 1
            guard index < bytes.count, (0x30...0x39).contains(bytes[index]) else {
                throw TimotheiaError.invalidArgument("invalid number fraction")
            }
            while index < bytes.count, (0x30...0x39).contains(bytes[index]) {
                index += 1
            }
        }
        if index < bytes.count, bytes[index] == 0x65 || bytes[index] == 0x45 { // e/E
            index += 1
            if index < bytes.count, bytes[index] == 0x2B || bytes[index] == 0x2D {
                index += 1
            }
            guard index < bytes.count, (0x30...0x39).contains(bytes[index]) else {
                throw TimotheiaError.invalidArgument("invalid number exponent")
            }
            while index < bytes.count, (0x30...0x39).contains(bytes[index]) {
                index += 1
            }
        }
        return .number(String(decoding: bytes[start..<index], as: UTF8.self))
    }
}
