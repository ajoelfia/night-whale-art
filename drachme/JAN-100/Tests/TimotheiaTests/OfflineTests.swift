import XCTest
@testable import Timotheia

/// Offline checks, no network: `swift test`.
final class OfflineTests: XCTestCase {

    func testJSONNestedPrecisionEscapesRoundTrip() throws {
        let parsed = try JSONValue.parse(
            "{\"id\":\"abc\",\"amount\":\"25\",\"fee\":0,\"nested\":{\"ok\":true},"
                + "\"list\":[1,2.50,null],\"text\":\"a\\\"b\\n\\u00e9\"}")
        XCTAssertEqual(parsed["id"]?.stringValue, "abc")
        XCTAssertEqual(parsed["fee"]?.numberText, "0")
        XCTAssertEqual(parsed["nested"]?["ok"]?.boolValue, true)
        let list = try XCTUnwrap(parsed["list"]?.arrayValue)
        XCTAssertEqual(list.count, 3)
        XCTAssertEqual(list[2], .null)
        XCTAssertEqual(list[1].numberText, "2.50", "decimal scale preserved")
        XCTAssertEqual(parsed["text"]?.stringValue, "a\"b\n\u{00E9}")
        let roundTrip = try JSONValue.parse(parsed.serialized())
        XCTAssertEqual(roundTrip["text"]?.stringValue, parsed["text"]?.stringValue)
        XCTAssertEqual(roundTrip["list"]?.arrayValue?[1].numberText, "2.50")
    }

    func testJSONSurrogatePair() throws {
        let parsed = try JSONValue.parse("\"\\ud83d\\ude00\"")
        XCTAssertEqual(parsed.stringValue, "\u{1F600}")
    }

    func testJSONMalformedRejected() {
        XCTAssertThrowsError(try JSONValue.parse("{\"a\":}"))
        XCTAssertThrowsError(try JSONValue.parse("[1,2] trailing"))
        XCTAssertThrowsError(try JSONValue.parse("\"\\ud83d\""))
        XCTAssertThrowsError(try JSONValue.parse("01"))
    }

    func testWholeUnitsRule() throws {
        XCTAssertEqual(try TimotheiaClient.validateWholeUnits("25"), "25")
        XCTAssertEqual(try TimotheiaClient.validateWholeUnits("0.01"), "0.01")
        XCTAssertEqual(try TimotheiaClient.validateWholeUnits("0"), "0")
        XCTAssertThrowsError(try TimotheiaClient.validateWholeUnits("1e6"))
        XCTAssertThrowsError(try TimotheiaClient.validateWholeUnits("-5"))
        XCTAssertThrowsError(try TimotheiaClient.validateWholeUnits(""))
        XCTAssertThrowsError(try TimotheiaClient.validateWholeUnits("1,000"))
        XCTAssertThrowsError(try TimotheiaClient.validateWholeUnits("01"))
        XCTAssertThrowsError(try TimotheiaClient.validateWholeUnits(".5"))
        XCTAssertThrowsError(try TimotheiaClient.validateWholeUnits("5."))
    }

    func testEVMAddressShape() {
        XCTAssertTrue(TimotheiaClient.isEVMAddress(
            "0x09B8a527BB6a9F1bee5f5334ACD849011e9067BF"))
        XCTAssertFalse(TimotheiaClient.isEVMAddress("0x1234"))
        XCTAssertFalse(TimotheiaClient.isEVMAddress(
            "09B8a527BB6a9F1bee5f5334ACD849011e9067BF"))
    }

    func testQueryEncoding() {
        let query = TimotheiaClient.queryString([
            ("need", "pay 0xB 5 USDC, 0xC confirms"),
            ("chain", "base")
        ])
        XCTAssertEqual(
            query,
            "?need=pay%200xB%205%20USDC%2C%200xC%20confirms&chain=base")
    }

    func testErrorShapes() throws {
        let structured = TimotheiaError.from(
            status: 422,
            parsed: try JSONValue.parse(
                "{\"error\":{\"code\":\"template_not_supported\","
                    + "\"message\":\"not on solana\",\"retryable\":false}}"),
            rawBody: "raw")
        guard case let .api(status, code, _, retryable, _) = structured else {
            return XCTFail("expected api error")
        }
        XCTAssertEqual(status, 422)
        XCTAssertEqual(code, "template_not_supported")
        XCTAssertFalse(retryable)

        let stringError = TimotheiaError.from(
            status: 409,
            parsed: try JSONValue.parse("{\"error\":\"in_progress\"}"),
            rawBody: "raw")
        guard case let .api(_, stringCode, _, _, _) = stringError else {
            return XCTFail("expected api error")
        }
        XCTAssertEqual(stringCode, "in_progress")
    }
}
